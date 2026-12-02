<?php

declare(strict_types=1);

namespace Neurophic\Laravel\Tests;

use Neurophic\Laravel\NeurophicServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [NeurophicServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('neurophic.api_key', 'nph_test');
    }
}
