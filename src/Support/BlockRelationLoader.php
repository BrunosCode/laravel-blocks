<?php

namespace BrunosCode\Blocks\Support;

use BrunosCode\Blocks\Models\Block;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Loads the #[FromRelation] properties of many blocks with one query per
 * relation, whatever the number of blocks.
 */
final class BlockRelationLoader
{
    /**
     * @param  iterable<mixed>  $blocks
     */
    public static function load(iterable $blocks): void
    {
        foreach (self::group($blocks) as $group) {
            $relation = $group['relation'];
            $models = $group['keys'] === []
                ? new Collection
                : $relation->query()->whereKey($group['keys'])->get()->keyBy(fn (Model $model): mixed => $model->getKey());

            foreach ($group['blocks'] as [$block, $value]) {
                $block->setLoadedBlockRelation($relation->property, $value, self::resolve($relation, $value, $models));
            }
        }
    }

    /**
     * Groups the blocks by relation, with the stored key of each block (in the
     * current shape of its class) and all the keys of the group.
     *
     * @param  iterable<mixed>  $blocks
     * @return array<string, array{relation: BlockRelation, blocks: list<array{Block, mixed}>, keys: list<int|string>}>
     */
    public static function group(iterable $blocks): array
    {
        /** @var array<string, array{relation: BlockRelation, blocks: list<array{Block, mixed}>, keys: list<int|string>}> $groups */
        $groups = [];
        $registry = app(BlockRegistry::class);

        foreach ($blocks as $block) {
            if (! $block instanceof Block) {
                continue;
            }

            $class = $registry->classFor($block->getAttribute('type'));
            $relations = $class === null ? [] : BlockRelations::for($class);

            if ($relations === []) {
                continue;
            }

            $payload = self::storedPayload($block);
            $version = $block->storedBlockDataVersion($class);

            if ($version < $class::version()) {
                $payload = $class::migrate($payload, $version);
            }

            foreach ($relations as $relation) {
                $value = $payload[$relation->storedKey] ?? null;
                $group = $relation->blockClass.'::'.$relation->property;

                $groups[$group]['relation'] = $relation;
                $groups[$group]['blocks'][] = [$block, $value];
                $groups[$group]['keys'] = [...$groups[$group]['keys'] ?? [], ...$relation->keysFrom($value)];
            }
        }

        foreach ($groups as $name => $group) {
            $groups[$name]['keys'] = array_values(array_unique($group['keys']));
        }

        return $groups;
    }

    /**
     * @param  Collection<array-key, Model>  $models
     * @return Model|Collection<int, Model>|null
     */
    private static function resolve(BlockRelation $relation, mixed $value, Collection $models): Model|Collection|null
    {
        $found = [];

        foreach ($relation->keysFrom($value) as $key) {
            if ($models->has($key)) {
                $found[] = $models->get($key);
            }
        }

        if ($relation->isMany) {
            return new Collection($found);
        }

        return $found[0] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    private static function storedPayload(Block $block): array
    {
        $raw = $block->getAttributes()['data'] ?? null;

        return $raw === null ? [] : (array) json_decode((string) $raw, true, flags: JSON_THROW_ON_ERROR);
    }
}
