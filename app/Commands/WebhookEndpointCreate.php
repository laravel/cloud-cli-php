<?php

namespace App\Commands;

use App\Client\Requests\CreateWebhookEndpointRequestData;
use App\Concerns\DefinesWebhookEndpointFields;
use App\Dto\Environment;
use App\Dto\WebhookEndpoint;

use function Laravel\Prompts\intro;
use function Laravel\Prompts\spin;

class WebhookEndpointCreate extends BaseCommand
{
    use DefinesWebhookEndpointFields;

    protected ?string $jsonDataClass = WebhookEndpoint::class;

    protected $signature = 'webhook-endpoint:create
                            {environment? : The environment ID or name}
                            {--url= : The HTTPS URL that receives the events}
                            {--events=* : An event to send (deployment.live, deployment.succeeded, deployment.failed, deployment.post_deploy_failed); repeat or comma-separate for several}
                            {--disabled : Create the endpoint without sending it events yet}';

    protected $description = 'Create a webhook endpoint for deployment events (its signing secret is shown only once)';

    public function handle()
    {
        $this->ensureClient();

        intro('Creating Webhook Endpoint');

        $environment = $this->resolvers()->environment()->from($this->argument('environment'));

        $endpoint = $this->loopUntilValid(fn () => $this->createEndpoint($environment));

        $this->warnIfSigningSecretMasked('Pass --show-sensitive when creating an endpoint to include it, or run `cloud webhook-endpoint:rotate-secret` for a new one.');

        $this->outputJsonIfWanted($endpoint);

        success("Webhook endpoint `{$endpoint->url}` created.");

        $this->showSigningSecret($endpoint);
    }

    protected function createEndpoint(Environment $environment): WebhookEndpoint
    {
        $this->defineUrlField();
        $this->form()->prompt('url');

        $this->defineEventsField();
        $this->form()->prompt('events');

        return spin(
            fn () => $this->client->webhookEndpoints()->create(
                new CreateWebhookEndpointRequestData(
                    environmentId: $environment->id,
                    url: $this->form()->get('url'),
                    events: array_values($this->form()->get('events')),
                    // The API enables new endpoints by default, so only a request to disable is sent.
                    enabled: $this->option('disabled') ? false : null,
                ),
            ),
            'Creating webhook endpoint...',
        );
    }
}
