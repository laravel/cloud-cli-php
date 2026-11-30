<?php

namespace App\Client\Resources\WebhookEndpoints;

use App\Client\Resources\Concerns\AcceptsInclude;
use App\Dto\WebhookEndpoint;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\PaginationPlugin\Contracts\Paginatable;

class ListWebhookEndpointsRequest extends Request implements Paginatable
{
    use AcceptsInclude;

    protected Method $method = Method::GET;

    public function __construct(
        protected string $environmentId,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/environments/{$this->environmentId}/webhook-endpoints";
    }

    public function createDtoFromResponse(Response $response): mixed
    {
        return array_map(fn ($endpoint) => WebhookEndpoint::createFromResponse([
            'data' => $endpoint,
            'included' => $response->json('included', []),
        ]), $response->json('data'));
    }
}
