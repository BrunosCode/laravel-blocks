<?php

use BrunosCode\Blocks\Facades\Blocks;
use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\CardBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\MappedBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TextVariant;

function storeBlock(string $type, array $data, array $attributes = []): Block
{
    $block = Block::query()->create(['blockable_type' => 'page', 'blockable_id' => 1, 'type' => $type, 'data' => $data, ...$attributes]);

    return Block::query()->findOrFail($block->id);
}

beforeEach(fn () => Blocks::register(CardBlock::class, MappedBlock::class));

it('keeps the shared and translated fields that an assigned array does not give', function () {
    $block = storeBlock('hero', ['title' => 'Welcome', 'link' => '/vini', 'text_variant' => 'dark']);

    $block->update(['data' => ['link' => '/contatti']]);

    expect($block->fresh()->data)
        ->link->toBe('/contatti')
        ->text_variant->toBe(TextVariant::Dark)
        ->title->toBe('Welcome');
});

it('keeps the missing fields of a block without translations', function () {
    $block = storeBlock('card', ['button_label' => 'Scopri', 'icon' => 'star', 'color' => 'red']);

    $block->update(['data' => ['color' => 'blue']]);

    expect($block->fresh()->data->toArray())->toBe(['button_label' => 'Scopri', 'iconName' => 'star', 'color' => 'blue']);
});

it('clears a field given as null', function () {
    $block = storeBlock('hero', ['title' => 'Welcome', 'link' => '/vini']);

    $block->update(['data' => ['link' => null]]);

    expect($block->fresh()->data->link)->toBeNull();
});

it('changes a mapped field given by either name', function (string $name) {
    $block = storeBlock('card', ['button_label' => 'Scopri']);

    $block->update(['data' => [$name => 'Acquista']]);

    expect($block->fresh()->data->buttonLabel)->toBe('Acquista');
})->with(['buttonLabel', 'button_label']);

it('saves and reads required fields whose input name is not the stored one', function () {
    $block = storeBlock('mapped', [
        'heading' => 'Vini',
        'icon' => 'star',
        'tone' => 'red',
        'main' => ['href' => '/vini'],
        'links' => [['href' => '/contatti']],
    ]);

    $block->update(['data' => ['icon' => 'heart']]);
    $block->putTranslation('en', ['title' => 'Wines'])->save();

    $stored = ['title' => 'Vini', 'iconName' => 'heart', 'colour' => 'red', 'main' => ['url' => '/vini'], 'links' => [['url' => '/contatti']]];

    expect($block->fresh()->data->toArray())->toBe($stored)
        ->and($block->fresh()->dataFor('en')->toArray())->toBe([...$stored, 'title' => 'Wines']);
});

it('does not carry over the data of the previous type', function () {
    $block = storeBlock('hero', ['title' => 'Welcome', 'link' => '/vini']);
    $block->type = 'banner';
    $block->data = ['link' => '/contatti'];
    $block->save();

    expect($block->fresh()->data->toArray())->toBe(['link' => '/contatti']);

    $block = storeBlock('card', ['color' => 'red']);
    $block->type = 'spacer';
    $block->data = [];
    $block->save();

    expect($block->fresh()->data->toArray())->toBe(['height' => 40]);
});

it('keeps the fields of a block stored with an older version', function () {
    $block = storeBlock('citation', ['text' => 'In vino veritas', 'author_name' => 'Plinio']);
    $block->newQuery()->whereKey($block->id)->toBase()->update(['data' => '{"author":"Plinio"}', 'data_version' => 1]);

    $block = $block->fresh();
    $block->update(['data' => ['text' => 'Nuovo testo']]);

    expect($block->fresh()->data)
        ->author_name->toBe('Plinio')
        ->text->toBe('Nuovo testo');
});
