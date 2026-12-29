<?php

use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableRowData;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TextVariant;
use BrunosCode\Blocks\UnknownBlock;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

function storedPayload(Block $block): array
{
    return json_decode(DB::table('blocks')->where('id', $block->id)->value('data'), true);
}

function makeBlock(array $attributes): Block
{
    return Block::create(['blockable_type' => 'page', 'blockable_id' => 1, ...$attributes]);
}

it('stores block data as flat json without a type envelope', function () {
    $block = makeBlock(['type' => 'spacer', 'data' => ['height' => 80]]);

    expect(storedPayload($block))->toBe(['height' => 80]);
});

it('keeps only the shared fields of a translatable block in the data column', function () {
    $block = makeBlock(['type' => 'hero', 'data' => ['title' => 'Città', 'link' => '/contatti']]);

    expect(storedPayload($block))->toBe(['link' => '/contatti', 'text_variant' => 'light']);
});

it('reads data back as the class registered for the type column', function () {
    $hero = makeBlock(['type' => 'hero', 'data' => ['title' => 'Welcome', 'text_variant' => 'dark']]);
    $table = makeBlock(['type' => 'table', 'data' => ['rows' => [['label' => 'Uve', 'value' => 'Corvina']]]]);

    $hero = $hero->fresh();
    $table = $table->fresh();

    expect($hero->data)->toBeInstanceOf(HeroBlock::class)
        ->and($hero->data->title)->toBe('Welcome')
        ->and($hero->data->text_variant)->toBe(TextVariant::Dark)
        ->and($table->data)->toBeInstanceOf(TableBlock::class)
        ->and($table->data->rows[0])->toBeInstanceOf(TableRowData::class)
        ->and($table->data->rows[0]->label)->toBe('Uve');
});

it('sets the type column from a BlockData object, whatever the attribute order', function () {
    $block = makeBlock(['data' => new HeroBlock(title: 'Welcome')]);

    expect($block->type)->toBe('hero')
        ->and($block->fresh()->data)->toBeInstanceOf(HeroBlock::class);
});

it('requires the type before data given as an array', function () {
    makeBlock(['data' => ['title' => 'Welcome'], 'type' => 'hero']);
})->throws(InvalidBlockData::class, 'No block class is registered for type [null]');

it('refuses a BlockData whose key does not match the type column', function () {
    makeBlock(['type' => 'table', 'data' => new HeroBlock(title: 'Welcome')]);
})->throws(InvalidBlockData::class, 'on a block of type [table]');

it('falls back to UnknownBlock and keeps the raw payload for an unregistered type', function () {
    Log::spy();
    DB::table('blocks')->insert([
        'blockable_type' => 'page',
        'blockable_id' => 1,
        'type' => 'removed_type',
        'data' => '{"foo":"bar"}',
        'sort_order' => 0,
    ]);

    $block = Block::query()->sole();
    $block->sort_order = 3;
    $block->save();

    expect($block->data)->toBeInstanceOf(UnknownBlock::class)
        ->and($block->data->payload)->toBe(['foo' => 'bar'])
        ->and(storedPayload($block))->toBe(['foo' => 'bar']);
    Log::shouldHaveReceived('warning')->once();
});

it('does not mark data dirty when only the stored json formatting differs', function () {
    $block = makeBlock(['type' => 'hero', 'data' => ['title' => 'Welcome']]);
    DB::table('blocks')->where('id', $block->id)->update([
        'data' => '{"text_variant": "light", "link": null}',
    ]);

    $block = $block->fresh();
    $block->data;

    expect($block->isDirty('data'))->toBeFalse();
});
