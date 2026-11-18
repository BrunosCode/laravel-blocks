<?php

namespace BrunosCode\Blocks;

use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Validation\TranslatableRuleInferrer;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class BlocksServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-blocks')
            ->hasConfigFile('blocks')
            ->hasMigration('create_blocks_table');
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(BlockRegistry::class, function (): BlockRegistry {
            return (new BlockRegistry)->register(...config('blocks.blocks', []));
        });

        /*
         * Runs before any provider boots, when every package config is merged,
         * and before laravel-data builds its DataConfig from config('data').
         */
        $this->app->booting(function (): void {
            $inferrers = config('data.rule_inferrers', []);

            if (! in_array(TranslatableRuleInferrer::class, $inferrers, true)) {
                config()->set('data.rule_inferrers', [...$inferrers, TranslatableRuleInferrer::class]);
            }
        });
    }
}
