<?php

use BrunosCode\Blocks\Facades\Blocks;
use BrunosCode\Blocks\Support\BlockDiscovery;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Discovered\GalleryBlock;
use BrunosCode\Blocks\Tests\Fixtures\Discovered\Nested\QuoteBlock;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    File::delete(BlockDiscovery::cachePath());
    config()->set('blocks.discover', [
        'BrunosCode\\Blocks\\Tests\\Fixtures\\Discovered' => __DIR__.'/../Fixtures/Discovered',
    ]);
    app()->forgetInstance(BlockRegistry::class);
});

afterEach(function () {
    File::delete(BlockDiscovery::cachePath());
});

it('registers the concrete block classes found in the discover directories', function () {
    expect(BlockDiscovery::discover())->toBe([GalleryBlock::class, QuoteBlock::class])
        ->and(Blocks::classFor('gallery'))->toBe(GalleryBlock::class)
        ->and(Blocks::classFor('quote'))->toBe(QuoteBlock::class)
        ->and(Blocks::classFor('hero'))->toBe(HeroBlock::class);
});

it('skips directories that do not exist', function () {
    config()->set('blocks.discover', ['App\\Blocks' => __DIR__.'/missing']);

    expect(BlockDiscovery::discover())->toBe([]);
});

it('reads the block classes from the cache instead of scanning', function () {
    $this->artisan('blocks:cache')->assertSuccessful();
    config()->set('blocks.discover', []);

    expect(File::exists(BlockDiscovery::cachePath()))->toBeTrue()
        ->and(BlockDiscovery::classes())->toBe([GalleryBlock::class, QuoteBlock::class]);

    $this->artisan('blocks:clear')->assertSuccessful();

    expect(File::exists(BlockDiscovery::cachePath()))->toBeFalse()
        ->and(BlockDiscovery::classes())->toBe([]);
});

it('caches and clears with optimize', function () {
    try {
        $this->artisan('optimize')->assertSuccessful();
        expect(File::exists(BlockDiscovery::cachePath()))->toBeTrue();
    } finally {
        $this->artisan('optimize:clear')->assertSuccessful();
    }

    expect(File::exists(BlockDiscovery::cachePath()))->toBeFalse();
});
