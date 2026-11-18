<?php

namespace BrunosCode\Blocks\Tests;

use BrunosCode\Blocks\BlocksServiceProvider;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableBlock;
use Orchestra\Testbench\TestCase as Orchestra;
use Spatie\LaravelData\LaravelDataServiceProvider;

class TestCase extends Orchestra
{
    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            LaravelDataServiceProvider::class,
            BlocksServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('blocks.locales', ['it', 'en']);
        $app['config']->set('blocks.fallback_locale', 'it');
        $app['config']->set('blocks.blocks', [
            HeroBlock::class,
            TableBlock::class,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        $migration = include __DIR__.'/../database/migrations/create_blocks_table.php.stub';
        $migration->up();
    }
}
