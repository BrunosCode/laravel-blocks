<?php

namespace BrunosCode\Blocks\Casts;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\UnknownBlock;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Turns the `data` JSON column into the BlockData class registered for the
 * model's `type` column. The JSON is stored flat, without a {type, data}
 * envelope: the type already lives in its own column.
 *
 * @implements CastsAttributes<BlockData|UnknownBlock|null, BlockData|UnknownBlock|array<string, mixed>|null>
 */
final class BlockDataCast implements CastsAttributes, ComparesCastableAttributes
{
    private const JSON_FLAGS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR;

    public function __construct(
        private readonly string $typeAttribute = 'type',
    ) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function get(Model $model, string $key, mixed $value, array $attributes): BlockData|UnknownBlock|null
    {
        if ($value === null) {
            return null;
        }

        $payload = is_array($value) ? $value : json_decode((string) $value, true, flags: JSON_THROW_ON_ERROR);
        $type = $attributes[$this->typeAttribute] ?? null;
        $class = $this->registry()->classFor($type);

        if ($class === null) {
            Log::warning('Block type has no registered class, falling back to UnknownBlock.', [
                'model' => $model::class,
                'id' => $model->getKey(),
                'type' => $type,
            ]);

            return new UnknownBlock($type, (array) $payload);
        }

        return $class::from($payload);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function set(Model $model, string $key, mixed $value, array $attributes): array
    {
        if ($value === null) {
            return [$key => null];
        }

        $type = $attributes[$this->typeAttribute] ?? null;

        if ($value instanceof UnknownBlock) {
            return [$key => json_encode($value->payload, self::JSON_FLAGS)];
        }

        if ($value instanceof BlockData) {
            $blockKey = $this->registry()->keyFor($value::class);

            if ($type !== null && $type !== $blockKey) {
                throw InvalidBlockData::typeMismatch($type, $value::class, $blockKey);
            }

            return [
                $key => $value->toJson(self::JSON_FLAGS),
                $this->typeAttribute => $blockKey,
            ];
        }

        if (is_array($value)) {
            $class = $this->registry()->classFor($type) ?? throw InvalidBlockData::unknownType($type);

            return [$key => $class::from($value)->toJson(self::JSON_FLAGS)];
        }

        throw InvalidBlockData::unsupportedValue(get_debug_type($value));
    }

    /**
     * Compares the stored JSON by content, so that a database that reformats
     * JSON (MySQL reorders keys and adds spaces) does not mark blocks dirty.
     */
    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        return $this->decode($firstValue) == $this->decode($secondValue);
    }

    private function decode(mixed $value): mixed
    {
        return is_string($value) ? json_decode($value, true) : $value;
    }

    private function registry(): BlockRegistry
    {
        return app(BlockRegistry::class);
    }
}
