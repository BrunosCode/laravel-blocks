<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Discovered;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;

#[Block('gallery')]
class GalleryBlock extends BlockData
{
    public function __construct(
        public int $columns = 3,
    ) {}
}
