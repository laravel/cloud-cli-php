<?php

namespace App\Client\Resources\WebhookEndpoints;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class DeleteWebhookEndpointRequest extends Request
{
    protected Method $method = Method::DELETE;

    public function __construct(
        protected string $webhookEndpointId,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->webhookEndpointId}";
    }
}
