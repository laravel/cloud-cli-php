<?php

namespace App\Client\Resources\WebhookEndpoints;

use App\Dto\WebhookDelivery;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class TestWebhookEndpointRequest extends Request
{
    protected Method $method = Method::POST;

    public function __construct(
        protected string $webhookEndpointId,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->webhookEndpointId}/test";
    }

    public function createDtoFromResponse(Response $response): mixed
    {
        return WebhookDelivery::createFromResponse($response->json());
    }
}
