<?php

use App\Client\Resources\Applications\ListApplicationsRequest;
use App\Client\Resources\Environments\GetEnvironmentRequest;
use App\Client\Resources\Environments\ListEnvironmentsRequest;
use App\Client\Resources\Meta\GetOrganizationRequest;
use App\Client\Resources\WebhookEndpoints\CreateWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\DeleteWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\GetWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\ListWebhookDeliveriesRequest;
use App\Client\Resources\WebhookEndpoints\ListWebhookEndpointsRequest;
use App\Client\Resources\WebhookEndpoints\RotateWebhookEndpointSecretRequest;
use App\Client\Resources\WebhookEndpoints\TestWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\UpdateWebhookEndpointRequest;
use App\ConfigRepository;
use App\Dto\WebhookDelivery;
use App\Dto\WebhookEndpoint;
use App\Git;
use App\LocalConfig;
use App\Prompts\Renderer;
use Illuminate\Support\Facades\Artisan;
use Laravel\Prompts\Key;
use Laravel\Prompts\Prompt;
use Saloon\Exceptions\Request\Statuses\InternalServerErrorException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\PendingRequest;
use Tests\Fixtures\InteractiveWebhookEndpointCreateCommand;
use Tests\Fixtures\InteractiveWebhookEndpointUpdateCommand;

beforeEach(function () {
    $this->mockConfig = Mockery::mock(ConfigRepository::class);
    $this->mockConfig->shouldReceive('apiTokens')->andReturn(collect(['test-api-token']));
    $this->app->instance(ConfigRepository::class, $this->mockConfig);

    $this->mockGit = Mockery::mock(Git::class);
    $this->mockGit->shouldReceive('remoteRepo')->andReturn('')->byDefault();
    $this->mockGit->shouldReceive('currentBranch')->andReturn('main')->byDefault();
    $this->app->instance(Git::class, $this->mockGit);

    $this->localConfig = Mockery::mock(LocalConfig::class);
    $this->localConfig->shouldReceive('get')->with('organization_id')->andReturn(null)->byDefault();
    $this->localConfig->shouldReceive('applicationId')->andReturn(null)->byDefault();
    $this->localConfig->shouldReceive('environmentId')->andReturn(null)->byDefault();
    $this->localConfig->shouldReceive('path')->andReturn('/project/.cloud/config.json')->byDefault();
    $this->app->instance(LocalConfig::class, $this->localConfig);
});

afterEach(function () {
    MockClient::destroyGlobal();
});

/**
 * @param  list<array>|null  $endpoints
 * @return stdClass Holds the body of the last create or update request, once one is sent.
 */
function setupWebhookEndpointMocks(?array $endpoints = null, array $delivery = []): stdClass
{
    $sent = new stdClass;
    $sent->body = null;

    $endpoints ??= [webhookEndpointResponse()];
    $environment = createEnvironmentResponse(['attributes' => ['branch' => 'main']]);

    MockClient::global([
        GetOrganizationRequest::class => MockResponse::make(organizationResponse(), 200),
        ListApplicationsRequest::class => MockResponse::make([
            'data' => [createApplicationResponse()],
            'included' => [organizationResponse()['data'], $environment],
            'links' => ['next' => null],
        ], 200),
        ListEnvironmentsRequest::class => MockResponse::make(['data' => [$environment], 'links' => ['next' => null]], 200),
        GetEnvironmentRequest::class => MockResponse::make(['data' => $environment], 200),
        ListWebhookEndpointsRequest::class => MockResponse::make(['data' => $endpoints, 'links' => ['next' => null]], 200),
        GetWebhookEndpointRequest::class => function (PendingRequest $request) use ($endpoints) {
            $endpoint = collect($endpoints)->first(fn (array $endpoint) => str_ends_with($request->getUrl(), '/webhook-endpoints/'.$endpoint['id']));

            return $endpoint
                ? MockResponse::make(['data' => $endpoint], 200)
                : MockResponse::make(['message' => 'Not found.'], 404);
        },
        CreateWebhookEndpointRequest::class => function (PendingRequest $request) use ($sent) {
            $sent->body = $request->body()->all();

            return MockResponse::make(['data' => webhookEndpointResponse([
                'id' => 'whe-new',
                'attributes' => [
                    'url' => $sent->body['url'],
                    'events' => $sent->body['events'],
                    'enabled' => $sent->body['enabled'] ?? true,
                    'last_delivery_at' => null,
                    'last_outcome' => null,
                    'secret' => 'whsec_one-time-secret',
                ],
            ])], 201);
        },
        UpdateWebhookEndpointRequest::class => function (PendingRequest $request) use ($sent) {
            $sent->body = $request->body()->all();

            return MockResponse::make(['data' => webhookEndpointResponse(['attributes' => $sent->body])], 200);
        },
        DeleteWebhookEndpointRequest::class => MockResponse::make([], 204),
        TestWebhookEndpointRequest::class => MockResponse::make(['data' => webhookDeliveryResponse(array_replace_recursive([
            'attributes' => ['event' => 'ping', 'attempt' => 1],
        ], $delivery))], 201),
        ListWebhookDeliveriesRequest::class => MockResponse::make([
            'data' => [
                webhookDeliveryResponse(['id' => 'whd-2', 'attributes' => ['outcome' => 'failed', 'response' => null, 'error' => 'Timed out', 'duration_ms' => null]]),
                webhookDeliveryResponse(),
            ],
            'links' => ['next' => null],
        ], 200),
        RotateWebhookEndpointSecretRequest::class => MockResponse::make(['data' => webhookEndpointResponse([
            'attributes' => ['secret' => 'whsec_rotated-secret'],
        ])], 200),
    ]);

    return $sent;
}

it('maps an endpoint and a delivery from the API', function () {
    $endpoint = WebhookEndpoint::createFromResponse(['data' => webhookEndpointResponse(['attributes' => ['secret' => 'whsec_x']])]);
    $delivery = WebhookDelivery::createFromResponse(['data' => webhookDeliveryResponse()]);

    expect($endpoint->id)->toBe('whe-1')
        ->and($endpoint->url)->toBe('https://example.com/webhooks/cloud')
        ->and($endpoint->events)->toBe(['deployment.succeeded', 'deployment.failed'])
        ->and($endpoint->eventLabels())->toBe('Deployment succeeded, Deployment failed')
        ->and($endpoint->enabled)->toBeTrue()
        ->and($endpoint->lastOutcomeLabel())->toBe('Succeeded')
        ->and($endpoint->secret)->toBe('whsec_x')
        ->and($delivery->eventId)->toBe('evt-1')
        ->and($delivery->statusCode())->toBe(200)
        ->and($delivery->durationMs)->toBe(142)
        ->and($delivery->failed())->toBeFalse();
});

it('lists the endpoints of an environment', function () {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:list', ['environment' => 'env-1', '--json' => true]);

    $endpoints = json_decode(Artisan::output(), true);

    expect($endpoints)->toHaveCount(1)
        ->and($endpoints[0])->toMatchArray([
            'id' => 'whe-1',
            'url' => 'https://example.com/webhooks/cloud',
            'events' => ['deployment.succeeded', 'deployment.failed'],
            'enabled' => true,
            'lastOutcome' => 'succeeded',
            'secret' => null,
        ]);

    MockClient::global()->assertSent(fn ($request) => $request instanceof ListWebhookEndpointsRequest
        && $request->resolveEndpoint() === '/environments/env-1/webhook-endpoints');
});

it('lists no endpoints', function () {
    setupWebhookEndpointMocks([]);

    Artisan::call('webhook-endpoint:list', ['environment' => 'env-1', '--json' => true]);

    expect(json_decode(Artisan::output(), true))->toBe([]);
});

it('gets an endpoint by ID', function () {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:get', ['webhook-endpoint' => 'whe-1', '--json' => true]);

    expect(json_decode(Artisan::output(), true))->toMatchArray(['id' => 'whe-1', 'url' => 'https://example.com/webhooks/cloud']);

    MockClient::global()->assertSent(fn ($request) => $request instanceof GetWebhookEndpointRequest
        && $request->resolveEndpoint() === '/webhook-endpoints/whe-1');
    MockClient::global()->assertNotSent(ListWebhookEndpointsRequest::class);
});

it('gets an endpoint by URL from the environment without trying it as an ID', function () {
    setupWebhookEndpointMocks([
        webhookEndpointResponse(),
        webhookEndpointResponse(['id' => 'whe-2', 'attributes' => ['url' => 'https://hooks.example.com/deploys']]),
    ]);

    Artisan::call('webhook-endpoint:get', ['webhook-endpoint' => 'https://hooks.example.com/deploys', '--json' => true]);

    expect(json_decode(Artisan::output(), true))->toMatchArray(['id' => 'whe-2']);

    MockClient::global()->assertNotSent(GetWebhookEndpointRequest::class);
    MockClient::global()->assertSent(fn ($request) => $request instanceof ListWebhookEndpointsRequest
        && $request->resolveEndpoint() === '/environments/env-1/webhook-endpoints');
});

it('fails when the identifier is neither an ID nor a URL in the environment', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:get', ['webhook-endpoint' => 'whe-missing', '--json' => true])->assertFailed();

    MockClient::global()->assertSent(GetWebhookEndpointRequest::class);
    MockClient::global()->assertSent(ListWebhookEndpointsRequest::class);
});

it('reports an API failure instead of treating it as not found', function () {
    setupWebhookEndpointMocks();

    MockClient::global()->addResponse(MockResponse::make(['message' => 'Server error'], 500), GetWebhookEndpointRequest::class);

    expect(fn () => Artisan::call('webhook-endpoint:get', ['webhook-endpoint' => 'whe-1', '--json' => true]))
        ->toThrow(InternalServerErrorException::class);

    MockClient::global()->assertNotSent(ListWebhookEndpointsRequest::class);
});

it('picks the only endpoint of the environment when none is given', function () {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:get', ['--json' => true]);

    expect(json_decode(Artisan::output(), true))->toMatchArray(['id' => 'whe-1']);
});

it('asks for an endpoint headlessly when the environment has several', function () {
    setupWebhookEndpointMocks([
        webhookEndpointResponse(),
        webhookEndpointResponse(['id' => 'whe-2', 'attributes' => ['url' => 'https://hooks.example.com/deploys']]),
    ]);

    $this->artisan('webhook-endpoint:get', ['--json' => true])->assertFailed();
});

it('creates an endpoint headlessly with repeated and comma-separated events', function () {
    $sent = setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:create', [
        'environment' => 'env-1',
        '--url' => 'https://example.com/hooks',
        '--events' => ['deployment.live,deployment.failed', 'deployment.post_deploy_failed'],
        '--json' => true,
    ])->assertSuccessful();

    expect($sent->body)->toBe([
        'url' => 'https://example.com/hooks',
        'events' => ['deployment.live', 'deployment.failed', 'deployment.post_deploy_failed'],
    ]);

    MockClient::global()->assertSent(fn ($request) => $request instanceof CreateWebhookEndpointRequest
        && $request->resolveEndpoint() === '/environments/env-1/webhook-endpoints');
});

it('creates a disabled endpoint with --disabled', function () {
    $sent = setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:create', [
        'environment' => 'env-1',
        '--url' => 'https://example.com/hooks',
        '--events' => ['deployment.live'],
        '--disabled' => true,
        '--json' => true,
    ])->assertSuccessful();

    expect($sent->body)->toBe([
        'url' => 'https://example.com/hooks',
        'events' => ['deployment.live'],
        'enabled' => false,
    ]);
});

it('requires a URL and events when creating headlessly', function (array $options) {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:create', ['environment' => 'env-1', '--json' => true, ...$options])->assertFailed();

    MockClient::global()->assertNotSent(CreateWebhookEndpointRequest::class);
})->with([
    'no URL' => [['--events' => ['deployment.live']]],
    'no events' => [['--url' => 'https://example.com/hooks']],
]);

it('fails headlessly when the API rejects the endpoint', function () {
    setupWebhookEndpointMocks();

    MockClient::global()->addResponse(MockResponse::make([
        'message' => 'The url field must start with https://.',
        'errors' => ['url' => ['The url field must start with https://.']],
    ], 422), CreateWebhookEndpointRequest::class);

    $this->artisan('webhook-endpoint:create', [
        'environment' => 'env-1',
        '--url' => 'http://example.com/hooks',
        '--events' => ['deployment.live'],
        '--json' => true,
    ])->assertFailed();
});

it('masks the signing secret in json by default', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:create', [
        'environment' => 'env-1',
        '--url' => 'https://example.com/hooks',
        '--events' => ['deployment.live'],
        '--json' => true,
    ])
        ->assertSuccessful()
        ->doesntExpectOutputToContain('whsec_one-time-secret')
        ->expectsOutputToContain('"secret":"*****"');
});

it('reveals the signing secret in json with --show-sensitive', function () {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:create', [
        'environment' => 'env-1',
        '--url' => 'https://example.com/hooks',
        '--events' => ['deployment.live'],
        '--json' => true,
        '--show-sensitive' => true,
    ]);

    expect(json_decode(Artisan::output(), true))->toMatchArray([
        'id' => 'whe-new',
        'secret' => 'whsec_one-time-secret',
    ]);
});

it('creates an endpoint interactively and shows the signing secret to a person', function () {
    Artisan::registerCommand(new InteractiveWebhookEndpointCreateCommand);

    $sent = setupWebhookEndpointMocks();

    Prompt::fake([
        ...str_split('https://example.com/hooks'),
        Key::ENTER,
        // Events: tick "Deployment live" and "Deployment failed".
        Key::SPACE,
        Key::DOWN,
        Key::DOWN,
        Key::SPACE,
        Key::ENTER,
    ]);

    $suppressed = Renderer::$suppressOutput;

    try {
        $this->artisan('test:interactive-webhook-endpoint-create', ['environment' => 'env-1'])
            ->assertSuccessful()
            ->expectsOutputToContain('whsec_one-time-secret')
            ->expectsOutputToContain('It will not be shown again.');
    } finally {
        Renderer::$suppressOutput = $suppressed;
    }

    expect($sent->body)->toBe([
        'url' => 'https://example.com/hooks',
        'events' => ['deployment.live', 'deployment.failed'],
    ]);
});

it('updates only the fields that were passed', function (array $options, array $body) {
    $sent = setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:update', [
        'webhook-endpoint' => 'whe-1',
        '--json' => true,
        ...$options,
    ])->assertSuccessful();

    expect($sent->body)->toBe($body);

    MockClient::global()->assertSent(fn ($request) => $request instanceof UpdateWebhookEndpointRequest
        && $request->resolveEndpoint() === '/webhook-endpoints/whe-1');
})->with([
    'url' => [['--url' => 'https://example.com/new'], ['url' => 'https://example.com/new']],
    'events' => [['--events' => ['deployment.live,deployment.succeeded']], ['events' => ['deployment.live', 'deployment.succeeded']]],
    'disabled' => [['--disabled' => true], ['enabled' => false]],
    'enabled' => [['--enabled' => true], ['enabled' => true]],
]);

it('refuses --enabled together with --disabled', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:update', [
        'webhook-endpoint' => 'whe-1',
        '--enabled' => true,
        '--disabled' => true,
        '--json' => true,
    ])->assertFailed();

    MockClient::global()->assertNotSent(UpdateWebhookEndpointRequest::class);
});

it('fails headlessly when there is nothing to update', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:update', ['webhook-endpoint' => 'whe-1', '--json' => true])->assertFailed();

    MockClient::global()->assertNotSent(UpdateWebhookEndpointRequest::class);
});

it('picks what to update interactively', function () {
    Artisan::registerCommand(new InteractiveWebhookEndpointUpdateCommand);

    $sent = setupWebhookEndpointMocks();

    Prompt::fake([
        // What to update: tick Enabled only.
        Key::DOWN,
        Key::DOWN,
        Key::SPACE,
        Key::ENTER,
        // Send events to this endpoint? Move from yes to no.
        Key::LEFT,
        Key::ENTER,
    ]);

    $this->artisan('test:interactive-webhook-endpoint-update', ['webhook-endpoint' => 'whe-1'])->assertSuccessful();

    expect($sent->body)->toBe(['enabled' => false]);
});

it('requires --force to delete headlessly', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:delete', ['webhook-endpoint' => 'whe-1', '--no-interaction' => true])->assertFailed();

    MockClient::global()->assertNotSent(DeleteWebhookEndpointRequest::class);
});

it('deletes an endpoint', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:delete', [
        'webhook-endpoint' => 'whe-1',
        '--force' => true,
        '--no-interaction' => true,
    ])->assertSuccessful();

    MockClient::global()->assertSent(fn ($request) => $request instanceof DeleteWebhookEndpointRequest
        && $request->resolveEndpoint() === '/webhook-endpoints/whe-1');
});

it('sends a test delivery and returns it', function () {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:test', ['webhook-endpoint' => 'whe-1', '--json' => true]);

    expect(json_decode(Artisan::output(), true))->toMatchArray([
        'id' => 'whd-1',
        'event' => 'ping',
        'outcome' => 'succeeded',
        'durationMs' => 142,
    ]);

    MockClient::global()->assertSent(fn ($request) => $request instanceof TestWebhookEndpointRequest
        && $request->resolveEndpoint() === '/webhook-endpoints/whe-1/test');
});

it('exits non-zero but still returns the delivery when the test delivery fails', function (string $outcome) {
    setupWebhookEndpointMocks(delivery: ['attributes' => ['outcome' => $outcome, 'response' => null, 'error' => 'Connection refused']]);

    $exitCode = Artisan::call('webhook-endpoint:test', ['webhook-endpoint' => 'whe-1', '--json' => true]);

    expect($exitCode)->toBe(1)
        ->and(json_decode(Artisan::output(), true))->toMatchArray([
            'outcome' => $outcome,
            'response' => null,
            'error' => 'Connection refused',
        ]);
})->with(['failed', 'blocked']);

it('lists deliveries with their requests and responses', function () {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:deliveries', ['webhook-endpoint' => 'whe-1', '--json' => true]);

    $deliveries = json_decode(Artisan::output(), true);

    expect($deliveries)->toHaveCount(2)
        ->and($deliveries[0])->toMatchArray(['id' => 'whd-2', 'outcome' => 'failed', 'response' => null, 'error' => 'Timed out'])
        ->and($deliveries[1]['request']['headers'])->toHaveKey('X-Cloud-Signature')
        ->and($deliveries[1]['response'])->toMatchArray(['status_code' => 200, 'body' => 'OK']);

    MockClient::global()->assertSent(fn ($request) => $request instanceof ListWebhookDeliveriesRequest
        && $request->resolveEndpoint() === '/webhook-endpoints/whe-1/deliveries');
});

it('requires --force to rotate the secret headlessly', function () {
    setupWebhookEndpointMocks();

    $this->artisan('webhook-endpoint:rotate-secret', ['webhook-endpoint' => 'whe-1', '--json' => true])->assertFailed();

    MockClient::global()->assertNotSent(RotateWebhookEndpointSecretRequest::class);
});

it('rotates the secret and masks it in json unless asked', function (bool $showSensitive, string $secret) {
    setupWebhookEndpointMocks();

    Artisan::call('webhook-endpoint:rotate-secret', [
        'webhook-endpoint' => 'whe-1',
        '--force' => true,
        '--json' => true,
        '--show-sensitive' => $showSensitive,
    ]);

    expect(json_decode(Artisan::output(), true))->toMatchArray(['id' => 'whe-1', 'secret' => $secret]);

    MockClient::global()->assertSent(fn ($request) => $request instanceof RotateWebhookEndpointSecretRequest
        && $request->resolveEndpoint() === '/webhook-endpoints/whe-1/secret');
})->with([
    'masked' => [false, '*****'],
    'revealed' => [true, 'whsec_rotated-secret'],
]);
