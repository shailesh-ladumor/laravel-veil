<?php

declare(strict_types=1);

namespace Veil;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class VeilServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('veil')
            ->hasConfigFile();
    }
}
