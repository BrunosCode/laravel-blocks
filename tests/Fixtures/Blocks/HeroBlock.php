<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\BlockData;
use Spatie\LaravelData\Attributes\Validation\Max;

#[Block('hero', label: 'Hero', icon: 'heroicon-o-star')]
class HeroBlock extends BlockData
{
    /**
     * @param  string|array<string, string|null>  $title
     * @param  string|array<string, string|null>|null  $subtitle
     */
    public function __construct(
        #[Translatable]
        public string|array $title,
        #[Translatable]
        public string|array|null $subtitle = null,
        #[Max(255)]
        public ?string $link = null,
        public TextVariant $text_variant = TextVariant::Light,
    ) {}
}
