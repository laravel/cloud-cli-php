<?php

namespace App\Dto;

use App\Dto\Transformers\MaskSensitiveValue;
use App\Enums\WebhookDeliveryOutcome;
use App\Enums\WebhookEventType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Attributes\WithTransformer;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

class WebhookEndpoint extends Data
{
    /**
     * @param  list<string>  $events
     */
    public function __construct(
        public readonly string $id,
        public readonly string $url,
        public readonly array $events = [],
        public readonly bool $enabled = true,
        #[WithCast(DateTimeInterfaceCast::class, type: CarbonImmutable::class)]
        public readonly ?CarbonImmutable $lastDeliveryAt = null,
        public readonly ?string $lastOutcome = null,
        #[WithCast(DateTimeInterfaceCast::class, type: CarbonImmutable::class)]
        public readonly ?CarbonImmutable $createdAt = null,
        #[WithTransformer(MaskSensitiveValue::class)]
        public readonly ?string $secret = null,
    ) {
        //
    }

    public function eventLabels(): string
    {
        return collect($this->events)->map(fn (string $event) => WebhookEventType::labelFor($event))->join(', ') ?: '—';
    }

    public function lastOutcomeLabel(): ?string
    {
        return WebhookDeliveryOutcome::labelFor($this->lastOutcome);
    }

    public static function createFromResponse(array $response): self
    {
        $data = $response['data'] ?? [];
        $attributes = $data['attributes'] ?? [];

        return self::from([
            'id' => $data['id'],
            'url' => $attributes['url'] ?? '',
            'events' => array_values($attributes['events'] ?? []),
            'enabled' => (bool) ($attributes['enabled'] ?? true),
            'lastDeliveryAt' => $attributes['last_delivery_at'] ?? null,
            'lastOutcome' => $attributes['last_outcome'] ?? null,
            'createdAt' => $attributes['created_at'] ?? null,
            'secret' => $attributes['secret'] ?? null,
        ]);
    }
}
