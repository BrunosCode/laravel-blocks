<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;
use Spatie\LaravelData\Attributes\Validation\Min;

#[Block('spacer', label: 'Spazio')]
class SpacerBlock extends BlockData
{
    public function __construct(
        #[Min(0)]
        public int $height = 40,
    ) {}
}
