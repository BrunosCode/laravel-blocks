<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\BlockData;

#[Block('table', label: 'Tabella')]
class TableBlock extends BlockData
{
    /**
     * @param  string|array<string, string|null>|null  $title
     * @param  array<int, TableRowData>  $rows
     */
    public function __construct(
        #[Translatable]
        public string|array|null $title = null,
        public array $rows = [],
    ) {}
}
