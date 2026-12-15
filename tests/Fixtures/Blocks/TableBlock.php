<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\TranslatableBlockData;

#[Block('table', label: 'Tabella')]
class TableBlock extends TranslatableBlockData
{
    /**
     * @param  array<int, TableRowData>  $rows
     */
    public function __construct(
        #[Translatable]
        public ?string $title = null,
        #[Translatable]
        public array $rows = [],
    ) {}
}
