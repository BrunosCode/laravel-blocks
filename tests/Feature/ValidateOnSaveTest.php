<?php

use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Models\BlockTranslation;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\SpacerBlock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

function newBlock(array $attributes): Block
{
    return new Block(['blockable_type' => 'page', 'blockable_id' => 1, ...$attributes]);
}

function validationErrorsOf(Closure $callback): array
{
    try {
        $callback();
    } catch (ValidationException $exception) {
        return $exception->errors();
    }

    return [];
}

it('validates data assigned as an array', function () {
    $errors = validationErrorsOf(fn () => newBlock(['type' => 'hero', 'data' => ['link' => '/contatti']]));

    expect($errors)->toHaveKey('title');
});

it('validates a block object before saving it', function () {
    $block = newBlock(['data' => new HeroBlock(title: 'Welcome', link: str_repeat('a', 256))]);

    expect(validationErrorsOf(fn () => $block->save()))->toHaveKey('link')
        ->and(Block::query()->count())->toBe(0);
});

it('validates blocks without translations', function () {
    $block = newBlock(['data' => new SpacerBlock(height: -5)]);

    expect(validationErrorsOf(fn () => $block->save()))->toHaveKey('height');
});

it('validates each unsaved translation merged with the shared fields', function () {
    $block = newBlock(['type' => 'hero', 'data' => ['title' => 'Welcome']]);
    $block->save();
    $block->putTranslation('en', ['title' => str_repeat('a', 256)]);

    expect(validationErrorsOf(fn () => $block->save()))->toHaveKey('title')
        ->and(BlockTranslation::query()->where('locale', 'en')->exists())->toBeFalse();
});

it('saves invalid data when validation on save is off', function () {
    config()->set('blocks.validate_on_save', false);

    newBlock(['data' => new HeroBlock(title: 'Welcome', link: str_repeat('a', 256))])->save();

    expect(Block::query()->count())->toBe(1);
});

it('does not load translations when neither data nor translations changed', function () {
    newBlock(['type' => 'hero', 'data' => ['title' => 'Welcome']])->save();
    $block = Block::query()->sole();

    DB::enableQueryLog();
    $block->sort_order = 3;
    $block->save();

    expect(collect(DB::getQueryLog())->pluck('query')->implode(' '))->not->toContain('block_translations');
});
