<?php

namespace App\Client\Resources\WebhookEndpoints;

use App\Client\Resources\Concerns\AcceptsInclude;
use App\Dto\WebhookEndpoint;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetWebhookEndpointRequest extends Request
{
    use AcceptsInclude;

    protected Method $method = Method::GET;

    public function __construct(
        protected string $webhookEndpointId,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->webhookEndpointId}";
    }

    public function createDtoFromResponse(Response $response): mixed
    {
        return WebhookEndpoint::createFromResponse($response->json());
    }
}
