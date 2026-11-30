<?php

namespace App\Client\Resources\WebhookEndpoints;

use App\Dto\WebhookDelivery;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\Paginatable;

class ListWebhookDeliveriesRequest extends Request implements Paginatable
{
    protected Method $method = Method::GET;

    public function __construct(
        protected string $webhookEndpointId,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->webhookEndpointId}/deliveries";
    }

    public function createDtoFromResponse(Response $response): mixed
    {
        return array_map(
            fn ($delivery) => WebhookDelivery::createFromResponse(['data' => $delivery]),
            $response->json('data'),
        );
    }
}
