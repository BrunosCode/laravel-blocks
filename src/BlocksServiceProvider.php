<?php

namespace BrunosCode\Blocks;

use BrunosCode\Blocks\Commands\CacheBlocksCommand;
use BrunosCode\Blocks\Commands\CheckBlockRelationsCommand;
use BrunosCode\Blocks\Commands\ClearBlocksCommand;
use BrunosCode\Blocks\Commands\InstallTranslationsCommand;
use BrunosCode\Blocks\Commands\MakeBlockCommand;
use BrunosCode\Blocks\Commands\UpgradeBlocksCommand;
use BrunosCode\Blocks\Support\BlockDiscovery;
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
            ->hasCommands([
                InstallTranslationsCommand::class,
                CacheBlocksCommand::class,
                ClearBlocksCommand::class,
                MakeBlockCommand::class,
                UpgradeBlocksCommand::class,
                CheckBlockRelationsCommand::class,
            ])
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
            return (new BlockRegistry)->register(...config('blocks.blocks', []), ...BlockDiscovery::classes());
        });
    }

    public function packageBooted(): void
    {
        $this->optimizes(optimize: 'blocks:cache', clear: 'blocks:clear');
    }
}
