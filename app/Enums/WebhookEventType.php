<?php

namespace App\Enums;

enum WebhookEventType: string
{
    case DEPLOYMENT_LIVE = 'deployment.live';
    case DEPLOYMENT_SUCCEEDED = 'deployment.succeeded';
    case DEPLOYMENT_FAILED = 'deployment.failed';
    case DEPLOYMENT_POST_DEPLOY_FAILED = 'deployment.post_deploy_failed';
    case PING = 'ping';

    public function label(): string
    {
        return match ($this) {
            self::DEPLOYMENT_LIVE => 'Deployment live',
            self::DEPLOYMENT_SUCCEEDED => 'Deployment succeeded',
            self::DEPLOYMENT_FAILED => 'Deployment failed',
            self::DEPLOYMENT_POST_DEPLOY_FAILED => 'Post-deploy command failed',
            self::PING => 'Ping',
        };
    }

    /**
     * The events an endpoint can subscribe to. Cloud sends a ping only when asked to test an endpoint.
     *
     * @return array<string, string>
     */
    public static function subscribableOptions(): array
    {
        return collect(self::cases())
            ->reject(fn (self $case) => $case === self::PING)
            ->mapWithKeys(fn (self $case) => [$case->value => $case->label()])
            ->toArray();
    }

    public static function labelFor(string $event): string
    {
        return self::tryFrom($event)?->label() ?? $event;
    }
}
