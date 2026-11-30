<?php

namespace App\Commands;

use App\Concerns\DefinesWebhookEndpointFields;
use App\Dto\WebhookEndpoint;

use function Laravel\Prompts\intro;
use function Laravel\Prompts\spin;

class WebhookEndpointRotateSecret extends BaseCommand
{
    use DefinesWebhookEndpointFields;

    protected ?string $jsonDataClass = WebhookEndpoint::class;

    protected $signature = 'webhook-endpoint:rotate-secret
                            {webhook-endpoint? : The webhook endpoint ID or URL}
                            {--force : Skip confirmation}';

    protected $description = 'Generate a new signing secret for a webhook endpoint (the current one stops working immediately)';

    public function handle()
    {
        $this->ensureClient();

        intro('Rotating Webhook Endpoint Secret');

        $endpoint = $this->resolvers()->webhookEndpoint()->from($this->argument('webhook-endpoint'));

        $this->confirmDestructive("Rotate the signing secret of webhook endpoint `{$endpoint->url}`? The current secret stops working immediately.");

        $endpoint = spin(
            fn () => $this->client->webhookEndpoints()->rotateSecret($endpoint->id),
            'Rotating signing secret...',
        );

        $this->warnIfSigningSecretMasked('Pass --show-sensitive to include it, or rotate again for a new one.');

        $this->outputJsonIfWanted($endpoint);

        success("Signing secret of webhook endpoint `{$endpoint->url}` rotated.");

        $this->showSigningSecret($endpoint);
    }
}
