<?php

namespace App\Client\Resources;

use App\Client\Requests\CreateWebhookEndpointRequestData;
use App\Client\Requests\UpdateWebhookEndpointRequestData;
use App\Client\Resources\WebhookEndpoints\CreateWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\DeleteWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\GetWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\ListWebhookDeliveriesRequest;
use App\Client\Resources\WebhookEndpoints\ListWebhookEndpointsRequest;
use App\Client\Resources\WebhookEndpoints\RotateWebhookEndpointSecretRequest;
use App\Client\Resources\WebhookEndpoints\TestWebhookEndpointRequest;
use App\Client\Resources\WebhookEndpoints\UpdateWebhookEndpointRequest;
use App\Dto\WebhookDelivery;
use App\Dto\WebhookEndpoint;
use Saloon\PaginationPlugin\Paginator;

class WebhookEndpointsResource extends Resource
{
    public function list(string $environmentId): Paginator
    {
        return $this->paginate(new ListWebhookEndpointsRequest($environmentId));
    }

    public function get(string $webhookEndpointId): WebhookEndpoint
    {
        $request = new GetWebhookEndpointRequest($webhookEndpointId);
        $response = $this->send($request);

        return $request->createDtoFromResponse($response);
    }

    public function create(CreateWebhookEndpointRequestData $data): WebhookEndpoint
    {
        $request = new CreateWebhookEndpointRequest($data);
        $response = $this->send($request);

        return $request->createDtoFromResponse($response);
    }

    public function update(UpdateWebhookEndpointRequestData $data): WebhookEndpoint
    {
        $request = new UpdateWebhookEndpointRequest($data);
        $response = $this->send($request);

        return $request->createDtoFromResponse($response);
    }

    public function delete(string $webhookEndpointId): void
    {
        $this->send(new DeleteWebhookEndpointRequest($webhookEndpointId));
    }

    public function test(string $webhookEndpointId): WebhookDelivery
    {
        $request = new TestWebhookEndpointRequest($webhookEndpointId);
        $response = $this->send($request);

        return $request->createDtoFromResponse($response);
    }

    public function deliveries(string $webhookEndpointId): Paginator
    {
        return $this->paginate(new ListWebhookDeliveriesRequest($webhookEndpointId));
    }

    public function rotateSecret(string $webhookEndpointId): WebhookEndpoint
    {
        $request = new RotateWebhookEndpointSecretRequest($webhookEndpointId);
        $response = $this->send($request);

        return $request->createDtoFromResponse($response);
    }
}
