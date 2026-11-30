<?php

use App\Middleware\AnnouncesAbandonment;
use App\Prompts\Renderer;
use Symfony\Component\Console\Output\BufferedOutput;

afterEach(function () {
    Renderer::$suppressOutput = false;
});

function abandonmentMiddleware(BufferedOutput $output): AnnouncesAbandonment
{
    $middleware = Mockery::mock(AnnouncesAbandonment::class)->makePartial();
    $middleware->shouldAllowMockingProtectedMethods();
    $middleware->shouldReceive('output')->andReturn($output);

    return $middleware;
}

it('points users to the npm package', function () {
    $output = new BufferedOutput;
    $called = false;

    abandonmentMiddleware($output)->handle('application:list', function () use (&$called) {
        $called = true;
    });

    expect($called)->toBeTrue()
        ->and($output->fetch())
        ->toContain('laravel/cloud-cli is abandoned')
        ->toContain('npm install -g @laravel/cloud-cli');
});

it('stays quiet for internal commands', function () {
    $output = new BufferedOutput;

    abandonmentMiddleware($output)->handle('_complete', fn () => null);

    expect($output->fetch())->toBe('');
});

it('stays quiet when output is JSON', function () {
    Renderer::$suppressOutput = true;
    $output = new BufferedOutput;

    abandonmentMiddleware($output)->handle('application:list', fn () => null);

    expect($output->fetch())->toBe('');
});
