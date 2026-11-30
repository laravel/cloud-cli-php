<?php

namespace App\Client\Resources\WebhookEndpoints;

use App\Client\Requests\UpdateWebhookEndpointRequestData;
use App\Dto\WebhookEndpoint;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class UpdateWebhookEndpointRequest extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::PATCH;

    public function __construct(
        protected UpdateWebhookEndpointRequestData $data,
    ) {
        //
    }

    public function resolveEndpoint(): string
    {
        return "/webhook-endpoints/{$this->data->webhookEndpointId}";
    }

    protected function defaultBody(): array
    {
        return $this->data->toRequestData();
    }

    public function createDtoFromResponse(Response $response): mixed
    {
        return WebhookEndpoint::createFromResponse($response->json());
    }
}
