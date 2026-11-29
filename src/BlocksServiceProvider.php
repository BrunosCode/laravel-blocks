<?php

namespace BrunosCode\Blocks;

use BrunosCode\Blocks\Commands\InstallTranslationsCommand;
use BrunosCode\Blocks\Support\BlockRegistry;
use Spatie\LaravelPackageTools\Commands\InstallCommand;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class BlocksServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-blocks')
            ->hasConfigFile('blocks')
            ->hasMigration('create_blocks_table')
            ->hasCommand(InstallTranslationsCommand::class)
            ->hasInstallCommand(function (InstallCommand $command): void {
                $command
                    ->publishConfigFile()
                    ->publishMigrations()
                    ->askToRunMigrations();
            });
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(BlockRegistry::class, function (): BlockRegistry {
            return (new BlockRegistry)->register(...config('blocks.blocks', []));
        });
    }
}
