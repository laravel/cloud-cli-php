<?php

namespace App\Commands;

use App\Dto\WebhookDelivery;

use function Laravel\Prompts\intro;
use function Laravel\Prompts\warning;

class WebhookEndpointDeliveries extends BaseCommand
{
    protected ?string $jsonDataClass = WebhookDelivery::class;

    protected bool $jsonDataIsCollection = true;

    protected $signature = 'webhook-endpoint:deliveries
                            {webhook-endpoint? : The webhook endpoint ID or URL}';

    protected $description = 'List the last 50 deliveries to a webhook endpoint, newest first';

    public function handle()
    {
        $this->ensureClient();

        intro('Webhook Deliveries');

        $endpoint = $this->resolvers()->webhookEndpoint()->from($this->argument('webhook-endpoint'));

        $items = $this->fetchList(
            fn () => $this->client->webhookEndpoints()->deliveries($endpoint->id),
            'Fetching webhook deliveries...',
        );

        $this->outputJsonIfWanted($items);

        if ($items->isEmpty()) {
            warning('No webhook deliveries found.');

            return self::SUCCESS;
        }

        dataTable(
            headers: ['ID', 'Event', 'Attempt', 'Outcome', 'Status Code', 'Duration (ms)', 'Created At'],
            rows: $items->map(fn (WebhookDelivery $delivery) => [
                $delivery->id,
                $delivery->event,
                (string) $delivery->attempt,
                $delivery->outcomeLabel(),
                (string) ($delivery->statusCode() ?? '—'),
                (string) ($delivery->durationMs ?? '—'),
                $delivery->createdAt?->toIso8601String() ?? '—',
            ])->toArray(),
        );
    }
}
