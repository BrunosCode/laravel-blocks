<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Discovered\Nested;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;

#[Block('quote')]
class QuoteBlock extends BlockData
{
    public function __construct(
        public string $text = '',
    ) {}
}
