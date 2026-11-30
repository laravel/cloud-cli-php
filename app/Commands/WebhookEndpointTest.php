<?php

namespace App\Commands;

use App\Dto\WebhookDelivery;
use App\Exceptions\CommandExitException;

use function Laravel\Prompts\error;
use function Laravel\Prompts\intro;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\warning;

class WebhookEndpointTest extends BaseCommand
{
    protected ?string $jsonDataClass = WebhookDelivery::class;

    protected $signature = 'webhook-endpoint:test
                            {webhook-endpoint? : The webhook endpoint ID or URL}';

    protected $description = 'Send a ping event to a webhook endpoint and show the delivery (exits non-zero when it fails)';

    public function handle()
    {
        $this->ensureClient();

        intro('Testing Webhook Endpoint');

        $endpoint = $this->resolvers()->webhookEndpoint()->from($this->argument('webhook-endpoint'));

        $delivery = spin(
            fn () => $this->client->webhookEndpoints()->test($endpoint->id),
            'Sending test delivery...',
        );

        // The request worked even when the delivery didn't, so a failed delivery still prints before exiting non-zero.
        try {
            $this->outputJsonIfWanted($delivery);
        } catch (CommandExitException $e) {
            throw $delivery->failed() ? new CommandExitException(self::FAILURE) : $e;
        }

        dataList([
            'Event' => $delivery->eventLabel(),
            'Outcome' => $delivery->outcomeLabel(),
            'Status Code' => (string) ($delivery->statusCode() ?? '—'),
            'Duration' => $delivery->durationMs === null ? '—' : "{$delivery->durationMs} ms",
            'Error' => $delivery->error ?? '—',
        ]);

        if ($delivery->failed()) {
            error("Test delivery to `{$endpoint->url}` {$delivery->outcome}.");

            return self::FAILURE;
        }

        if ($delivery->outcome === 'pending') {
            warning("Test delivery to `{$endpoint->url}` is still pending. Check it with `cloud webhook-endpoint:deliveries`.");

            return self::SUCCESS;
        }

        success("Test delivery to `{$endpoint->url}` succeeded.");
    }
}
