<?php

namespace BrunosCode\Blocks\Models\Concerns;

/**
 * Appends a new block after the last one of the same owner when no
 * sort_order is given. An explicit sort_order, 0 included, is kept.
 */
trait SortsBlocks
{
    public static function bootSortsBlocks(): void
    {
        static::creating(function (self $block): void {
            if ($block->getAttribute('sort_order') !== null) {
                return;
            }

            $lastSortOrder = static::query()
                ->where('blockable_type', $block->getAttribute('blockable_type'))
                ->where('blockable_id', $block->getAttribute('blockable_id'))
                ->max('sort_order');

            $block->setAttribute('sort_order', ((int) $lastSortOrder) + 1);
        });
    }
}
