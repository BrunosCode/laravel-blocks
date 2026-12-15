<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Models;

use BrunosCode\Blocks\Models\Block;

/**
 * A block model that casts `type` to an enum, as apps often do.
 */
class EnumTypedBlock extends Block
{
    protected function casts(): array
    {
        return [...parent::casts(), 'type' => BlockKind::class];
    }
}
