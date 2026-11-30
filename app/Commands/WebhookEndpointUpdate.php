<?php

namespace App\Commands;

use App\Client\Requests\UpdateWebhookEndpointRequestData;
use App\Concerns\DefinesWebhookEndpointFields;
use App\Dto\WebhookEndpoint;
use App\Exceptions\CommandExitException;

use function Laravel\Prompts\intro;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\spin;

class WebhookEndpointUpdate extends BaseCommand
{
    use DefinesWebhookEndpointFields;

    protected ?string $jsonDataClass = WebhookEndpoint::class;

    protected $signature = 'webhook-endpoint:update
                            {webhook-endpoint? : The webhook endpoint ID or URL}
                            {--url= : The HTTPS URL that receives the events}
                            {--events=* : An event to send (deployment.live, deployment.succeeded, deployment.failed, deployment.post_deploy_failed); repeat or comma-separate for several. Replaces the current events}
                            {--enabled : Send events to the endpoint}
                            {--disabled : Stop sending events to the endpoint}
                            {--force : Force update without confirmation}';

    protected $description = 'Update a webhook endpoint';

    public function handle()
    {
        $this->ensureClient();

        intro('Updating Webhook Endpoint');

        $endpoint = $this->resolvers()->webhookEndpoint()->from($this->argument('webhook-endpoint'));

        $this->defineUrlField($endpoint);
        $this->defineEventsField($endpoint);
        $this->defineEnabledField($endpoint);

        foreach ($this->form()->filled() as $resolver) {
            $this->reportChange(
                $resolver->label(),
                $resolver->previousValue(),
                $this->describeValue($resolver->value()),
            );
        }

        $updatedEndpoint = $this->runUpdate(
            fn () => $this->updateEndpoint($endpoint),
            fn () => $this->collectDataAndUpdate($endpoint),
        );

        $this->outputJsonIfWanted($updatedEndpoint);

        success("Webhook endpoint `{$updatedEndpoint->url}` updated.");
    }

    protected function updateEndpoint(WebhookEndpoint $endpoint): WebhookEndpoint
    {
        $events = $this->form()->get('events');

        return spin(
            fn () => $this->client->webhookEndpoints()->update(
                new UpdateWebhookEndpointRequestData(
                    webhookEndpointId: $endpoint->id,
                    url: $this->form()->get('url'),
                    events: $events === null ? null : array_values($events),
                    enabled: $this->form()->boolean('enabled'),
                ),
            ),
            'Updating webhook endpoint...',
        );
    }

    protected function collectDataAndUpdate(WebhookEndpoint $endpoint): WebhookEndpoint
    {
        $selection = multiselect(
            label: 'What do you want to update?',
            options: collect($this->form()->defined())
                ->mapWithKeys(fn ($field) => [$field->key => $field->label()])
                ->toArray(),
        );

        if (empty($selection)) {
            $this->outputErrorOrThrow('No fields to update. Select at least one option.');

            throw new CommandExitException(self::FAILURE);
        }

        foreach ($selection as $field) {
            $this->form()->prompt($field);
        }

        return $this->updateEndpoint($endpoint);
    }

    protected function describeValue(mixed $value): ?string
    {
        return match (true) {
            is_array($value) => implode(', ', $value),
            is_bool($value) => $value ? 'true' : 'false',
            default => $value,
        };
    }
}
