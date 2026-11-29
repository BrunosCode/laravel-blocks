<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\TranslatableBlockData;
use Spatie\LaravelData\Attributes\Validation\Max;

#[Block('hero', label: 'Hero', icon: 'heroicon-o-star')]
class HeroBlock extends TranslatableBlockData
{
    public function __construct(
        #[Translatable, Max(255)]
        public string $title,
        #[Translatable]
        public ?string $subtitle = null,
        #[Max(255)]
        public ?string $link = null,
        public TextVariant $text_variant = TextVariant::Light,
    ) {}
}
