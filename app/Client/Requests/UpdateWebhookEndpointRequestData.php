<?php

namespace App\Client\Requests;

class UpdateWebhookEndpointRequestData extends RequestData
{
    /**
     * @param  list<string>|null  $events
     */
    public function __construct(
        public readonly string $webhookEndpointId,
        public readonly ?string $url = null,
        public readonly ?array $events = null,
        public readonly ?bool $enabled = null,
    ) {
        //
    }

    public function toRequestData(): array
    {
        return $this->filter([
            'url' => $this->url,
            'events' => $this->events,
            'enabled' => $this->enabled,
        ]);
    }
}
