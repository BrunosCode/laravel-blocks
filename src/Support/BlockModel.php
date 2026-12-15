<?php

namespace BrunosCode\Blocks\Support;

use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Models\Block;

/**
 * Resolves the block model from config('blocks.model'), so apps can extend
 * Block with their own relations and media.
 */
final class BlockModel
{
    /**
     * @return class-string<Block>
     */
    public static function className(): string
    {
        $class = config('blocks.model', Block::class);

        if (! is_string($class) || ($class !== Block::class && ! is_subclass_of($class, Block::class))) {
            throw InvalidBlockData::invalidModel(is_string($class) ? $class : get_debug_type($class));
        }

        return $class;
    }
}
