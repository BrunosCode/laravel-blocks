<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use Spatie\LaravelData\Data;

class TableRowData extends Data
{
    public function __construct(
        public string $label,
        public ?string $value = null,
    ) {}
}
