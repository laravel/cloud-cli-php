<?php

namespace App\Commands;

use function Laravel\Prompts\intro;
use function Laravel\Prompts\spin;

class WebhookEndpointDelete extends BaseCommand
{
    protected $signature = 'webhook-endpoint:delete
                            {webhook-endpoint? : The webhook endpoint ID or URL}
                            {--force : Skip confirmation}';

    protected $description = 'Delete a webhook endpoint';

    public function handle()
    {
        $this->ensureClient();

        intro('Deleting Webhook Endpoint');

        $endpoint = $this->resolvers()->webhookEndpoint()->from($this->argument('webhook-endpoint'));

        $this->confirmDestructive("Delete webhook endpoint `{$endpoint->url}`? Cloud will stop sending it events.");

        spin(
            fn () => $this->client->webhookEndpoints()->delete($endpoint->id),
            'Deleting webhook endpoint...',
        );

        $this->outputJsonIfWanted('Webhook endpoint deleted.');

        success("Webhook endpoint `{$endpoint->url}` deleted.");
    }
}
