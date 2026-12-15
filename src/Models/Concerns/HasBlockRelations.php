<?php

namespace BrunosCode\Blocks\Models\Concerns;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Support\BlockRelationLoader;
use BrunosCode\Blocks\Support\BlockRelations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Keeps the models loaded for the #[FromRelation] properties of the block
 * data. They live on the block, not on the data object, so they survive a new
 * read of `data` (e.g. in another locale), and they are dropped as soon as the
 * stored key changes.
 */
trait HasBlockRelations
{
    /**
     * Loaded models by property, with the key they were loaded for.
     *
     * @var array<string, array{key: mixed, value: mixed}>
     */
    protected array $loadedBlockRelations = [];

    /**
     * Loads the #[FromRelation] properties of the queried blocks, one query per
     * relation for all of them.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithBlockRelations(Builder $query): void
    {
        $query->afterQuery(function (Collection $blocks): void {
            BlockRelationLoader::load($blocks);
        });
    }

    public function loadBlockRelations(): static
    {
        BlockRelationLoader::load([$this]);

        return $this;
    }

    /**
     * @internal Used by BlockRelationLoader.
     */
    public function setLoadedBlockRelation(string $property, mixed $key, mixed $value): void
    {
        $this->loadedBlockRelations[$property] = ['key' => $key, 'value' => $value];

        $cached = $this->classCastCache['data'] ?? null;

        if ($cached instanceof BlockData) {
            $this->applyBlockRelations($cached);
        }
    }

    /**
     * Fills the loaded relations on a data object; leaves the others unset, so
     * that reading them goes through BlockData::__get().
     *
     * @internal Used by BlockDataCast.
     */
    public function applyBlockRelations(BlockData $data): void
    {
        foreach (BlockRelations::for($data::class) as $property => $relation) {
            $loaded = $this->loadedBlockRelations[$property] ?? null;

            if ($loaded !== null && $loaded['key'] == $data->{$relation->key}) {
                $data->{$property} = $loaded['value'];
            } else {
                unset($data->{$property});
            }
        }
    }
}
