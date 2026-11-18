<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Translatable;
use Spatie\LaravelData\Data;

class TableRowData extends Data
{
    /**
     * @param  string|array<string, string|null>  $label
     */
    public function __construct(
        #[Translatable]
        public string|array $label,
        public ?string $value = null,
    ) {}
}
