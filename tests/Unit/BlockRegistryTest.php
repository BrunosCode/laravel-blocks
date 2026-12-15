<?php

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Facades\Blocks;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\HeroBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\SpacerBlock;
use BrunosCode\Blocks\Tests\Fixtures\Blocks\TableBlock;

it('registers the classes listed in config and maps keys both ways', function () {
    expect(Blocks::all())->toMatchArray(['hero' => HeroBlock::class, 'table' => TableBlock::class, 'spacer' => SpacerBlock::class])
        ->and(Blocks::classFor('hero'))->toBe(HeroBlock::class)
        ->and(Blocks::classFor('missing'))->toBeNull()
        ->and(Blocks::keyFor(TableBlock::class))->toBe('table')
        ->and(Blocks::metadataFor(HeroBlock::class)->icon)->toBe('heroicon-o-star');
});

it('refuses a class without the #[Block] attribute', function () {
    (new BlockRegistry)->register(get_class(new class('x') extends BlockData
    {
        public function __construct(public string $title) {}
    }));
})->throws(InvalidBlockData::class, 'must carry the #[Block] attribute');

it('refuses two classes with the same key', function () {
    $duplicate = new #[Block('hero')] class('x') extends BlockData
    {
        public function __construct(public string $title) {}
    };

    (new BlockRegistry)->register(HeroBlock::class, $duplicate::class);
})->throws(InvalidBlockData::class, 'already registered');

it('refuses a translatable class when block translations are not installed', function () {
    config()->set('blocks.translations.enabled', false);

    (new BlockRegistry)->register(HeroBlock::class);
})->throws(InvalidBlockData::class, 'blocks:install-translations');

it('registers plain blocks when block translations are not installed', function () {
    config()->set('blocks.translations.enabled', false);

    expect((new BlockRegistry)->register(SpacerBlock::class)->all())->toBe(['spacer' => SpacerBlock::class]);
});
