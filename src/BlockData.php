<?php

namespace BrunosCode\Blocks;

use BrunosCode\Blocks\Exceptions\BlockRelationNotLoaded;
use BrunosCode\Blocks\Support\BlockRelations;
use Closure;
use Illuminate\Database\Eloquent\Collection;
use Spatie\LaravelData\Data;

/**
 * Base class for every block type. Subclasses declare their fields as typed
 * properties and carry the #[Block] attribute with their key.
 */
abstract class BlockData extends Data
{
    /**
     * Constraints for the #[FromRelation] queries, keyed by property name.
     * Each closure receives the query builder of the related model.
     *
     * @return array<string, Closure>
     */
    public static function eagerLoad(): array
    {
        return [];
    }

    /**
     * The version of this block's schema. Raise it when you rename, move or
     * reshape fields, and handle the old shapes in migrate().
     */
    public static function version(): int
    {
        return 1;
    }

    /**
     * Turns data stored with an older version() into the current shape. It
     * receives the stored payload (for a translatable block: the shared fields
     * plus the translated fields of one locale, some of which may be missing)
     * and the version it was stored with.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public static function migrate(array $payload, int $fromVersion): array
    {
        return $payload;
    }

    /**
     * Called for #[FromRelation] properties that were not loaded.
     */
    public function __get(string $name): mixed
    {
        $relation = BlockRelations::for(static::class)[$name] ?? null;

        if ($relation === null) {
            trigger_error('Undefined property: '.static::class.'::$'.$name, E_USER_WARNING);

            return null;
        }

        if (BlockRelations::throwsWhenNotLoaded()) {
            throw BlockRelationNotLoaded::make(static::class, $name);
        }

        return $relation->isMany ? new Collection : null;
    }

    /**
     * Leaves the #[FromRelation] properties out of toArray() and toJson(), and
     * so out of the stored JSON.
     *
     * @return array<string, bool>
     */
    protected function exceptProperties(): array
    {
        return array_fill_keys(array_keys(BlockRelations::for(static::class)), true);
    }
}
