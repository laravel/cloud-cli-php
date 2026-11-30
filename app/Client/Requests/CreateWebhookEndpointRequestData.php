<?php

namespace App\Client\Requests;

class CreateWebhookEndpointRequestData extends RequestData
{
    /**
     * @param  list<string>  $events
     */
    public function __construct(
        public readonly string $environmentId,
        public readonly string $url,
        public readonly array $events,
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
