<?php

use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Tests\Fixtures\Models\CustomBlock;
use Workbench\App\Models\Page;

it('appends new blocks after the last block of the same owner', function () {
    $home = Page::create(['title' => 'Home']);
    $about = Page::create(['title' => 'Chi siamo']);

    $first = $home->blocks()->create(['type' => 'spacer', 'data' => []]);
    $second = $home->blocks()->create(['type' => 'spacer', 'data' => []]);
    $other = $about->blocks()->create(['type' => 'spacer', 'data' => []]);

    expect([$first->sort_order, $second->sort_order, $other->sort_order])->toBe([1, 2, 1]);
});

it('keeps an explicit sort order, zero included', function () {
    $page = Page::create(['title' => 'Home']);
    $page->blocks()->create(['type' => 'spacer', 'data' => [], 'sort_order' => 5]);

    $block = $page->blocks()->create(['type' => 'spacer', 'data' => [], 'sort_order' => 0]);

    expect($block->sort_order)->toBe(0);
});

it('returns the blocks ordered by sort order', function () {
    $page = Page::create(['title' => 'Home']);
    $page->blocks()->create(['type' => 'spacer', 'data' => ['height' => 30], 'sort_order' => 2]);
    $page->blocks()->create(['type' => 'spacer', 'data' => ['height' => 10], 'sort_order' => 1]);

    expect($page->blocks->map(fn ($block) => $block->data->height)->all())->toBe([10, 30]);
});

it('uses the block model set in the config', function () {
    config()->set('blocks.model', CustomBlock::class);
    $page = Page::create(['title' => 'Home']);
    $page->blocks()->create(['type' => 'spacer', 'data' => []]);

    expect($page->blocks->first())->toBeInstanceOf(CustomBlock::class);
});

it('refuses a block model that does not extend Block', function () {
    config()->set('blocks.model', Page::class);

    Page::create(['title' => 'Home'])->blocks()->get();
})->throws(InvalidBlockData::class, 'must extend BrunosCode\\Blocks\\Models\\Block');
