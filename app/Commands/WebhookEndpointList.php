<?php

namespace App\Commands;

use App\Dto\WebhookEndpoint;
use Laravel\Prompts\Key;

use function Laravel\Prompts\intro;
use function Laravel\Prompts\warning;

class WebhookEndpointList extends BaseCommand
{
    protected ?string $jsonDataClass = WebhookEndpoint::class;

    protected bool $jsonDataIsCollection = true;

    protected $signature = 'webhook-endpoint:list
                            {environment? : The environment ID or name}';

    protected $description = 'List the webhook endpoints of an environment';

    public function handle()
    {
        $this->ensureClient();

        intro('Webhook Endpoints');

        $environment = $this->resolvers()->environment()->from($this->argument('environment'));

        $items = $this->fetchList(
            fn () => $this->client->webhookEndpoints()->list($environment->id),
            'Fetching webhook endpoints...',
        );

        $this->outputJsonIfWanted($items);

        if ($items->isEmpty()) {
            warning('No webhook endpoints found.');

            return self::SUCCESS;
        }

        dataTable(
            headers: ['ID', 'URL', 'Events', 'Enabled', 'Last Delivery', 'Last Outcome'],
            rows: $items->map(fn (WebhookEndpoint $endpoint) => [
                $endpoint->id,
                $endpoint->url,
                implode(', ', $endpoint->events),
                $endpoint->enabled ? 'Yes' : 'No',
                $endpoint->lastDeliveryAt?->toIso8601String() ?? '—',
                $endpoint->lastOutcomeLabel() ?? '—',
            ])->toArray(),
            actions: [
                Key::ENTER => [
                    fn ($row) => $this->call('webhook-endpoint:get', ['webhook-endpoint' => $row[0]]),
                    'View',
                ],
            ],
        );
    }
}
