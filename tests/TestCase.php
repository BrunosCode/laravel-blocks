<?php

namespace BrunosCode\Blocks\Tests;

use BrunosCode\Blocks\BlocksServiceProvider;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\BannerBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\CategoryBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\CitationBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\ProductSelectionBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\SpacerBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableBlock;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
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
        $app['config']->set('database.connections.testing.foreign_key_constraints', true);
        $app['config']->set('app.locale', 'it');
        $app['config']->set('blocks.translations.enabled', true);
        $app['config']->set('blocks.locales', ['it', 'en', 'de']);
        $app['config']->set('blocks.fallback_locale', 'it');
        $app['config']->set('blocks.discover', []);
        $app['config']->set('blocks.blocks', [
            HeroBlock::class,
            TableBlock::class,
            SpacerBlock::class,
            CategoryBlock::class,
            ProductSelectionBlock::class,
            CitationBlock::class,
            BannerBlock::class,
        ]);
    }

    protected function defineDatabaseMigrations(): void
    {
        foreach (['create_blocks_table', 'create_block_translations_table'] as $name) {
            $migration = include __DIR__."/../database/migrations/{$name}.php.stub";
            $migration->up();
        }

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable();
            $table->string('name');
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });
    }
}
