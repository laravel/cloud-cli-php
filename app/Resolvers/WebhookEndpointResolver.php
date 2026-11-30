<?php

namespace App\Resolvers;

use App\Dto\Environment;
use App\Dto\WebhookEndpoint;
use App\Resolvers\Concerns\HasAnApplication;
use Illuminate\Support\Collection;
use Saloon\Exceptions\Request\Statuses\NotFoundException;

use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;

class WebhookEndpointResolver extends Resolver
{
    use HasAnApplication;

    protected ?Environment $environment = null;

    public function from(?string $idOrUrl = null): ?WebhookEndpoint
    {
        $endpoint = ($idOrUrl ? $this->fromIdentifier($idOrUrl) : null)
            ?? ($idOrUrl ? null : $this->fromInput());

        if (! $endpoint) {
            $this->failAndExit('Unable to resolve webhook endpoint: '.($idOrUrl ?? 'Provide a valid webhook endpoint ID or URL.').'. Run `cloud webhook-endpoint:list --json` to see available webhook endpoints.');
        }

        $this->displayResolved('Webhook endpoint', $endpoint->url, $endpoint->id);

        return $endpoint;
    }

    /**
     * Endpoint IDs have no documented prefix, so anything that isn't a URL is tried as an ID first.
     */
    public function fromIdentifier(string $identifier): ?WebhookEndpoint
    {
        if (! str_contains($identifier, '://')) {
            $endpoint = $this->fetchById($identifier);

            if ($endpoint) {
                return $endpoint;
            }
        }

        return $this->fromUrl($identifier);
    }

    public function fromInput(): ?WebhookEndpoint
    {
        $environment = $this->environment();
        $endpoints = $this->fetchAll($environment);

        if ($endpoints->isEmpty()) {
            $this->failAndExit("No webhook endpoints found for environment {$environment->name}. Create one with `cloud webhook-endpoint:create`.");
        }

        if ($endpoints->hasSole()) {
            return $endpoints->first();
        }

        $options = $endpoints->mapWithKeys(fn (WebhookEndpoint $endpoint) => [$endpoint->id => $endpoint->url])->toArray();

        $this->ensureInteractive('Multiple webhook endpoints found. Provide a webhook endpoint ID or URL.', ['options' => $options]);

        $selected = select(
            label: 'Webhook endpoint',
            options: $options,
            info: fn ($id) => $id,
        );

        $this->displayResolved = false;

        return $endpoints->firstWhere('id', $selected);
    }

    protected function fetchById(string $id): ?WebhookEndpoint
    {
        // Only a 404 means "not an ID"; anything else (an expired token, an outage) must surface as itself.
        try {
            return spin(
                fn () => $this->client->webhookEndpoints()->get($id),
                'Fetching webhook endpoint...',
            );
        } catch (NotFoundException) {
            return null;
        }
    }

    protected function fromUrl(string $url): ?WebhookEndpoint
    {
        $normalize = fn (string $value) => rtrim($value, '/');

        return $this->fetchAll($this->environment())
            ->first(fn (WebhookEndpoint $endpoint) => $normalize($endpoint->url) === $normalize($url));
    }

    /**
     * @return Collection<int, WebhookEndpoint>
     */
    protected function fetchAll(Environment $environment): Collection
    {
        return spin(
            fn () => $this->client->webhookEndpoints()->list($environment->id)->collect()->collect(),
            'Fetching webhook endpoints...',
        );
    }

    protected function environment(): Environment
    {
        return $this->environment ??= $this->resolvers()
            ->environment()
            ->withApplication($this->application())
            ->resolve();
    }

    protected function idPrefix(): callable
    {
        // The API documents no ID prefix, so identifiers are tried by ID in fromIdentifier() instead.
        return fn () => false;
    }
}
