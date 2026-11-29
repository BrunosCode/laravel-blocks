<?php

namespace BrunosCode\Blocks\Concerns;

use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Support\BlockModel;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * For models that own blocks (pages, products…): blocks() ordered by
 * sort_order, using the block model set in config('blocks.model').
 */
trait HasBlocks
{
    /**
     * @return MorphMany<Block, $this>
     */
    public function blocks(): MorphMany
    {
        return $this->morphMany(BlockModel::className(), 'blockable')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
