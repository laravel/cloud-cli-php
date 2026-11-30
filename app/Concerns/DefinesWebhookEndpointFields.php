<?php

namespace App\Concerns;

use App\Dto\WebhookEndpoint;
use App\Enums\WebhookEventType;
use App\Support\Form;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

trait DefinesWebhookEndpointFields
{
    protected function form(): Form
    {
        if (! isset($this->form)) {
            parent::form()->options([
                ...$this->options(),
                'events' => $this->eventsOption(),
                'enabled' => $this->enabledOption(),
            ]);
        }

        return $this->form;
    }

    /**
     * An array option that was never passed arrives as [], which Form would take as an answer.
     * Each value may also be a comma-separated list.
     *
     * @return list<string>|null
     */
    protected function eventsOption(): ?array
    {
        if (! $this->hasOption('events')) {
            return null;
        }

        $events = collect($this->option('events'))
            ->flatMap(fn (string $value) => explode(',', $value))
            ->map(fn (string $event) => trim($event))
            ->filter()
            ->unique()
            ->values()
            ->all();

        return $events === [] ? null : $events;
    }

    protected function enabledOption(): ?bool
    {
        $enabled = $this->hasOption('enabled') && $this->option('enabled');
        $disabled = $this->hasOption('disabled') && $this->option('disabled');

        if ($enabled && $disabled) {
            $this->failAndExit('Pass either --enabled or --disabled, not both.');
        }

        return match (true) {
            $enabled => true,
            $disabled => false,
            default => null,
        };
    }

    protected function defineUrlField(?WebhookEndpoint $endpoint = null): void
    {
        $this->form()->define(
            'url',
            fn ($resolver) => $resolver->fromInput(
                fn (?string $value) => text(
                    label: 'URL',
                    placeholder: 'https://example.com/webhooks/cloud',
                    default: $value ?? $endpoint->url ?? '',
                    required: true,
                    hint: 'Cloud sends a signed POST request here for each event. It must use HTTPS.',
                ),
            ),
        )->setLabel('URL')->setPreviousValue($endpoint?->url);
    }

    protected function defineEventsField(?WebhookEndpoint $endpoint = null): void
    {
        $this->form()->define(
            'events',
            fn ($resolver) => $resolver->fromInput(
                fn (?array $value) => multiselect(
                    label: 'Events',
                    options: WebhookEventType::subscribableOptions(),
                    default: $value ?? $endpoint->events ?? [],
                    required: true,
                ),
            ),
        )->setLabel('Events')->setPreviousValue($endpoint ? implode(', ', $endpoint->events) : null);
    }

    protected function defineEnabledField(WebhookEndpoint $endpoint): void
    {
        $this->form()->define(
            'enabled',
            fn ($resolver) => $resolver->fromInput(
                fn (?bool $value) => confirm(
                    label: 'Send events to this endpoint?',
                    default: $value ?? $endpoint->enabled,
                ),
            ),
        )->setLabel('Enabled')->setPreviousValue($endpoint->enabled ? 'true' : 'false');
    }

    /**
     * --show-sensitive only governs JSON. Here a person is reading, and the API returns the secret only this once.
     */
    protected function showSigningSecret(WebhookEndpoint $endpoint): void
    {
        dataList([
            'ID' => $endpoint->id,
            'URL' => $endpoint->url,
            'Events' => $endpoint->eventLabels(),
            'Enabled' => $endpoint->enabled ? 'Yes' : 'No',
            'Signing Secret' => $endpoint->secret ?? '—',
        ]);

        warning('Save this signing secret now. It will not be shown again.');
    }

    protected function warnIfSigningSecretMasked(string $howToGetAnother): void
    {
        if ($this->wantsJson() && ! $this->option('show-sensitive')) {
            $this->outputWarning("The signing secret is masked and cannot be retrieved again. {$howToGetAnother}");
        }
    }
}
