<?php

namespace App\Middleware;

use App\Middleware\Concerns\SkipsInternalCommands;
use App\Prompts\Renderer;
use Symfony\Component\Console\Output\ConsoleOutput;
use Symfony\Component\Console\Output\OutputInterface;

class AnnouncesAbandonment implements CommandMiddleware
{
    use SkipsInternalCommands;

    public const MESSAGE = <<<'TXT'
    <comment>laravel/cloud-cli is abandoned and will no longer receive updates.</comment>
    Install its replacement with <info>npm install -g @laravel/cloud-cli</info> or <info>brew install laravel/tap/cloud</info>.
    Your saved tokens carry over. Learn more: https://www.npmjs.com/package/@laravel/cloud-cli

    TXT;

    public function handle($command, callable $next)
    {
        // JSON errors go to stderr, so the notice would corrupt them for machine readers.
        if (! $this->isInternalCommand($command) && ! Renderer::$suppressOutput) {
            $this->output()->writeln(self::MESSAGE);
        }

        return $next();
    }

    protected function output(): OutputInterface
    {
        return (new ConsoleOutput)->getErrorOutput();
    }
}
