<?php

namespace App\Dto;

use App\Enums\WebhookDeliveryOutcome;
use App\Enums\WebhookEventType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;

class WebhookDelivery extends Data
{
    /**
     * @param  array{url?: string, headers?: array<string, string>, body?: string}  $request
     * @param  array{status_code?: int, headers?: array<string, string>, body?: string|null}|null  $response
     */
    public function __construct(
        public readonly string $id,
        public readonly string $event,
        public readonly string $outcome,
        public readonly ?string $eventId = null,
        public readonly int $attempt = 1,
        public readonly array $request = [],
        public readonly ?array $response = null,
        public readonly ?string $error = null,
        public readonly ?int $durationMs = null,
        #[WithCast(DateTimeInterfaceCast::class, type: CarbonImmutable::class)]
        public readonly ?CarbonImmutable $createdAt = null,
    ) {
        //
    }

    public function eventLabel(): string
    {
        return WebhookEventType::labelFor($this->event);
    }

    public function outcomeLabel(): string
    {
        return WebhookDeliveryOutcome::labelFor($this->outcome) ?? $this->outcome;
    }

    public function statusCode(): ?int
    {
        return $this->response['status_code'] ?? null;
    }

    public function failed(): bool
    {
        return in_array($this->outcome, [WebhookDeliveryOutcome::FAILED->value, WebhookDeliveryOutcome::BLOCKED->value], true);
    }

    public static function createFromResponse(array $response): self
    {
        $data = $response['data'] ?? [];
        $attributes = $data['attributes'] ?? [];

        return self::from([
            'id' => $data['id'],
            'event' => $attributes['event'] ?? '',
            'outcome' => $attributes['outcome'] ?? WebhookDeliveryOutcome::PENDING->value,
            'eventId' => $attributes['event_id'] ?? null,
            'attempt' => $attributes['attempt'] ?? 1,
            'request' => $attributes['request'] ?? [],
            'response' => $attributes['response'] ?? null,
            'error' => $attributes['error'] ?? null,
            'durationMs' => $attributes['duration_ms'] ?? null,
            'createdAt' => $attributes['created_at'] ?? null,
        ]);
    }
}
