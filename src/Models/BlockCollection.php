<?php

namespace BrunosCode\Blocks\Models;

use BrunosCode\Blocks\Support\BlockRelationLoader;
use Illuminate\Database\Eloquent\Collection;

/**
 * @template TKey of array-key
 * @template TModel of Block
 *
 * @extends Collection<TKey, TModel>
 */
class BlockCollection extends Collection
{
    /**
     * Loads the #[FromRelation] properties of the blocks, one query per relation.
     */
    public function loadBlockRelations(): static
    {
        BlockRelationLoader::load($this);

        return $this;
    }
}
