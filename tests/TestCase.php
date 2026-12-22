<?php

declare(strict_types=1);

namespace Ladumor\Veil\Tests;

use Illuminate\Support\Facades\Facade;
use Ladumor\Veil\Contracts\Vault;
use Ladumor\Veil\Facades\Veil as VeilFacade;
use Ladumor\Veil\Veil;
use Ladumor\Veil\VeilServiceProvider;
use Laravel\Ai\AiServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return array_values(array_filter([
            class_exists(AiServiceProvider::class) ? AiServiceProvider::class : null,
            VeilServiceProvider::class,
        ]));
    }

    protected function getPackageAliases($app): array
    {
        return ['Veil' => VeilFacade::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('veil.vault.driver', 'array');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }

    /**
     * Rebuild Veil with config overrides.
     *
     * @param  array<string, mixed>  $config
     */
    protected function veil(array $config = []): Veil
    {
        foreach ($config as $key => $value) {
            config()->set('veil.'.$key, $value);
        }

        $this->app?->forgetInstance(Veil::class);
        $this->app?->forgetInstance(Vault::class);
        Facade::clearResolvedInstance(Veil::class);

        return app(Veil::class);
    }
}
