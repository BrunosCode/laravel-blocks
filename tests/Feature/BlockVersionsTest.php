<?php

use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Models\BlockTranslation;
use Illuminate\Support\Facades\DB;
use Workbench\App\Models\Page;

/**
 * Inserts a block as an older version of its class stored it.
 *
 * @param  array<string, mixed>  $data
 * @param  array<string, array<string, mixed>>  $translations
 */
function storeOutdatedBlock(string $type, array $data, array $translations = []): Block
{
    $page = Page::create(['title' => 'Home']);
    $id = DB::table('blocks')->insertGetId([
        'blockable_type' => $page->getMorphClass(),
        'blockable_id' => $page->id,
        'type' => $type,
        'data' => json_encode($data),
        'data_version' => 1,
        'sort_order' => 1,
    ]);

    foreach ($translations as $locale => $values) {
        DB::table('block_translations')->insert(['block_id' => $id, 'locale' => $locale, 'data' => json_encode($values)]);
    }

    return Block::findOrFail($id);
}

/**
 * @return array<string, mixed>
 */
function storedTranslation(Block $block, string $locale): array
{
    return BlockTranslation::query()->where('block_id', $block->id)->where('locale', $locale)->firstOrFail()->data;
}

it('stores new blocks with the current version', function () {
    $block = Page::create(['title' => 'Home'])->blocks()->create(['type' => 'banner', 'data' => ['link' => '/vini']]);

    expect($block->fresh()->data_version)->toBe(2);
});

it('reads a block stored with an older version in the current shape', function () {
    $block = storeOutdatedBlock('banner', ['url' => '/vini']);

    expect($block->data->link)->toBe('/vini');
});

it('reads a translatable block stored with an older version in every locale', function () {
    $block = storeOutdatedBlock('citation', ['author' => 'Bruno'], [
        'it' => ['quote' => 'Il vino è poesia'],
        'en' => ['quote' => 'Wine is poetry'],
    ]);

    expect($block->data->text)->toBe('Il vino è poesia')
        ->and($block->data->author_name)->toBe('Bruno')
        ->and($block->dataFor('en')->text)->toBe('Wine is poetry')
        ->and($block->dataFor('de')->text)->toBe('Il vino è poesia');
});

it('rewrites the shared data and every locale when an outdated block is saved', function () {
    $block = storeOutdatedBlock('citation', ['author' => 'Bruno'], [
        'it' => ['quote' => 'Il vino è poesia'],
        'en' => ['quote' => 'Wine is poetry'],
    ]);

    $block->sort_order = 3;
    $block->save();

    expect(json_decode($block->getRawOriginal('data'), true))->toBe(['author_name' => 'Bruno'])
        ->and($block->data_version)->toBe(2)
        ->and(storedTranslation($block, 'it'))->toBe(['text' => 'Il vino è poesia'])
        ->and(storedTranslation($block, 'en'))->toBe(['text' => 'Wine is poetry']);
});

it('keeps the changes made to an outdated block while upgrading it', function () {
    $block = storeOutdatedBlock('citation', ['author' => 'Bruno'], [
        'it' => ['quote' => 'Il vino è poesia'],
        'en' => ['quote' => 'Wine is poetry'],
    ]);

    $block->setBlockLocale('en');
    $block->data->text = 'Wine is bottled poetry';
    $block->save();

    expect(json_decode($block->getRawOriginal('data'), true))->toBe(['author_name' => 'Bruno'])
        ->and(storedTranslation($block, 'en'))->toBe(['text' => 'Wine is bottled poetry'])
        ->and(storedTranslation($block, 'it'))->toBe(['text' => 'Il vino è poesia']);
});

it('upgrades every outdated block with blocks:upgrade', function () {
    $banner = storeOutdatedBlock('banner', ['url' => '/vini']);
    $quote = storeOutdatedBlock('citation', ['author' => 'Bruno'], ['it' => ['quote' => 'Il vino è poesia']]);

    $this->artisan('blocks:upgrade')
        ->expectsOutputToContain('Upgraded 2 blocks.')
        ->assertSuccessful();

    expect(json_decode($banner->fresh()->getRawOriginal('data'), true))->toBe(['link' => '/vini'])
        ->and(storedTranslation($quote, 'it'))->toBe(['text' => 'Il vino è poesia']);

    $this->artisan('blocks:upgrade')->expectsOutputToContain('Upgraded 0 blocks.');
});

it('reports the blocks that fail validation after the upgrade', function () {
    storeOutdatedBlock('citation', ['author' => 'Bruno']);

    $this->artisan('blocks:upgrade')
        ->expectsOutputToContain('Upgraded 0 blocks.')
        ->assertFailed();
});
