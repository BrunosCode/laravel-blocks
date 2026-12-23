<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapName;

/**
 * Stores `buttonLabel` as `button_label`, and reads `iconName` from `icon` too.
 */
#[Block('card')]
class CardBlock extends BlockData
{
    public function __construct(
        #[MapName('button_label')]
        public ?string $buttonLabel = null,
        #[MapInputName('icon')]
        public ?string $iconName = null,
        public string $color = 'white',
    ) {}
}
