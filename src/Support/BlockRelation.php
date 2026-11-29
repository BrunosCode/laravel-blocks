<?php

namespace BrunosCode\Blocks\Support;

use BrunosCode\Blocks\BlockData;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A #[FromRelation] property of a block class.
 */
final class BlockRelation
{
    /**
     * @param  class-string<BlockData>  $blockClass
     * @param  class-string<Model>  $model
     * @param  list<string>  $with
     */
    public function __construct(
        public readonly string $blockClass,
        public readonly string $property,
        public readonly string $model,
        public readonly string $key,
        public readonly string $storedKey,
        public readonly array $with,
        public readonly bool $isMany,
    ) {}

    /**
     * @return Builder<Model>
     */
    public function query(): Builder
    {
        $query = $this->model::query();

        if ($this->with !== []) {
            $query->with($this->with);
        }

        $constraint = $this->blockClass::eagerLoad()[$this->property] ?? null;

        if ($constraint instanceof Closure) {
            $constraint($query);
        }

        return $query;
    }

    /**
     * The keys stored in the block, without nulls.
     *
     * @return list<int|string>
     */
    public function keysFrom(mixed $value): array
    {
        $keys = $this->isMany ? (is_array($value) ? $value : []) : [$value];

        return array_values(array_filter($keys, fn (mixed $key): bool => is_int($key) || (is_string($key) && $key !== '')));
    }
}
