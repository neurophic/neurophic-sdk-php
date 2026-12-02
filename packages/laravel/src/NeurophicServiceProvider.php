<?php

declare(strict_types=1);

namespace Neurophic\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\ServiceProvider;
use Neurophic\Neurophic;

final class NeurophicServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/neurophic.php', 'neurophic');

        $this->app->singleton(NeurophicManager::class, static function (Container $app): NeurophicManager {
            /** @var Repository $config */
            $config = $app->make('config');

            $apiKey = $config->get('neurophic.api_key');
            $baseUrl = $config->get('neurophic.base_url');
            $timeout = $config->get('neurophic.timeout');

            return new NeurophicManager(new Neurophic(
                apiKey: is_string($apiKey) && $apiKey !== '' ? $apiKey : null,
                baseUrl: is_string($baseUrl) && $baseUrl !== '' ? $baseUrl : null,
                timeout: is_numeric($timeout) ? (int) $timeout : 30,
            ));
        });

        $this->app->alias(NeurophicManager::class, 'neurophic');

        $this->app->singleton(
            Neurophic::class,
            static fn (Container $app): Neurophic => $app->make(NeurophicManager::class)->client(),
        );
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/neurophic.php' => config_path('neurophic.php'),
            ], 'neurophic-config');
        }
    }
}
