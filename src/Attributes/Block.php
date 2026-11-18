<?php

namespace BrunosCode\Blocks\Attributes;

use Attribute;

/**
 * Marks a BlockData class as a block type and carries its metadata.
 * The key is what gets stored in the `type` column.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class Block
{
    public function __construct(
        public readonly string $key,
        public readonly ?string $label = null,
        public readonly ?string $icon = null,
        public readonly ?string $category = null,
    ) {}
}
