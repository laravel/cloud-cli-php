<?php

namespace App\Commands;

use App\Dto\WebhookEndpoint;

use function Laravel\Prompts\intro;

class WebhookEndpointGet extends BaseCommand
{
    protected ?string $jsonDataClass = WebhookEndpoint::class;

    protected $signature = 'webhook-endpoint:get
                            {webhook-endpoint? : The webhook endpoint ID or URL}';

    protected $description = 'Get webhook endpoint details';

    public function handle()
    {
        $this->ensureClient();

        intro('Webhook Endpoint Details');

        $endpoint = $this->resolvers()->webhookEndpoint()->from($this->argument('webhook-endpoint'));

        $this->outputJsonIfWanted($endpoint);

        dataList([
            'ID' => $endpoint->id,
            'URL' => $endpoint->url,
            'Events' => $endpoint->eventLabels(),
            'Enabled' => $endpoint->enabled ? 'Yes' : 'No',
            'Last Delivery At' => $endpoint->lastDeliveryAt?->toIso8601String() ?? '—',
            'Last Outcome' => $endpoint->lastOutcomeLabel() ?? '—',
            'Created At' => $endpoint->createdAt?->toIso8601String() ?? '—',
        ]);
    }
}
