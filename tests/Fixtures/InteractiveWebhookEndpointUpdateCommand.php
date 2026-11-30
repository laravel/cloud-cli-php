<?php

namespace Tests\Fixtures;

use App\Commands\WebhookEndpointUpdate;
use App\Prompts\Renderer;
use Laravel\Prompts\Prompt;
use Symfony\Component\Console\Input\InputInterface;

/**
 * STDIN is not a TTY under the test runner, so this forces the interactive path of webhook-endpoint:update.
 */
class InteractiveWebhookEndpointUpdateCommand extends WebhookEndpointUpdate
{
    public function __construct()
    {
        $this->signature = str_replace('webhook-endpoint:update', 'test:interactive-webhook-endpoint-update', $this->signature);

        parent::__construct();
    }

    protected function isInteractive(): bool
    {
        return true;
    }

    protected function configurePrompts(InputInterface $input): void
    {
        // The test runner can look like an agent or CI, which hides the human output under test.
        Renderer::$suppressOutput = false;

        parent::configurePrompts($input);

        Prompt::interactive(true);
    }
}
