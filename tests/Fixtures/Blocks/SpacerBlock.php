<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;

#[Block('spacer', label: 'Spazio')]
class SpacerBlock extends BlockData
{
    public function __construct(
        public int $height = 40,
    ) {}
}
