<?php

declare(strict_types=1);

namespace Banulakwin\FilamentPageBuilder\Tests;

use Banulakwin\FilamentPageBuilder\FilamentPageBuilderServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            FilamentPageBuilderServiceProvider::class,
        ];
    }
}
