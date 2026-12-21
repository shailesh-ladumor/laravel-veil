<?php

declare(strict_types=1);

namespace Veil\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Veil\VeilServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [VeilServiceProvider::class];
    }
}
