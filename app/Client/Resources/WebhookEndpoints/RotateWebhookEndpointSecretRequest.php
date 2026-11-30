<?php

namespace App\Client\Resources\WebhookEndpoints;

use App\Dto\WebhookEndpoint;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class RotateWebhookEndpointSecretRequest extends Request
{
    protected Method $method = Method::POST;

    public function __construct(
        protected string $webhookEndpointId,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->webhookEndpointId}/secret";
    }

    public function createDtoFromResponse(Response $response): mixed
    {
        return WebhookEndpoint::createFromResponse($response->json());
    }
}
