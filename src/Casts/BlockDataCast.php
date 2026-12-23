<?php

namespace BrunosCode\Blocks\Casts;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Support\BlockRelations;
use BrunosCode\Blocks\Support\Locales;
use BrunosCode\Blocks\TranslatableBlockData;
use BrunosCode\Blocks\UnknownBlock;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\ComparesCastableAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Spatie\LaravelData\Support\DataConfig;

/**
 * Turns the `data` JSON column into the BlockData class registered for the
 * model's `type` column. The JSON is stored flat, without a {type, data}
 * envelope: the type already lives in its own column.
 *
 * For a TranslatableBlockData, `data` holds only the shared fields: the
 * #[Translatable] ones are read from and queued for block_translations, in
 * the model's block locale.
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
        $locale = $model instanceof Block ? $model->getBlockLocale() : app()->getLocale();

        return $this->read($model, $value, $attributes, $locale, rememberTranslation: true);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function read(Model $model, mixed $value, array $attributes, string $locale, bool $rememberTranslation = false): BlockData|UnknownBlock|null
    {
        if ($value === null) {
            return null;
        }

        $payload = (array) (is_array($value) ? $value : json_decode((string) $value, true, flags: JSON_THROW_ON_ERROR));
        $type = $attributes[$this->typeAttribute] ?? null;
        $class = $this->registry()->classFor($type);

        if ($class === null) {
            Log::warning('Block type has no registered class, falling back to UnknownBlock.', [
                'model' => $model::class,
                'id' => $model->getKey(),
                'type' => $type,
            ]);

            return new UnknownBlock($type, $payload);
        }

        if (! is_subclass_of($class, TranslatableBlockData::class)) {
            return $this->withRelations($model, $class::from($this->upgrade($model, $class, $payload)));
        }

        $translatable = $this->translatableModel($model, $class);
        $fields = $class::translatableFields();
        $block = $class::from($this->translatedPayload($translatable, $class, $locale, $payload));

        if ($rememberTranslation) {
            $translatable->rememberBlockTranslation($locale, $this->only($block->toArray(), $fields));
        }

        return $this->withRelations($model, $block);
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
                $key => $this->store($model, $value),
                $this->typeAttribute => $blockKey,
            ];
        }

        if (is_array($value)) {
            $class = $this->registry()->classFor($type) ?? throw InvalidBlockData::unknownType($type);

            $value = [
                ...$this->withInputNames($class, $this->currentPayload($model, $class, $key, $attributes)),
                ...$this->withInputNames($class, $value),
            ];
            $block = config('blocks.validate_on_save', true) ? $class::validateAndCreate($value) : $class::from($value);

            return [$key => $this->store($model, $block)];
        }

        throw InvalidBlockData::unsupportedValue(get_debug_type($value));
    }

    /**
     * The current values of the block, for the fields that an assigned array
     * does not give: assigning some fields leaves the others as they are.
     *
     * @param  class-string<BlockData>  $class
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function currentPayload(Model $model, string $class, string $key, array $attributes): array
    {
        $stored = $this->isDataOfAnotherType($model, $key, $attributes) ? null : $this->decode($attributes[$key] ?? null);

        if (is_subclass_of($class, TranslatableBlockData::class)) {
            $translatable = $this->translatableModel($model, $class);

            return $this->translatedPayload($translatable, $class, $translatable->getBlockLocale(), (array) $stored);
        }

        return $stored === null ? [] : $this->upgrade($model, $class, (array) $stored);
    }

    /**
     * Gives mapped properties the name that laravel-data validates. It ignores
     * a property given by its PHP name, or by the name it is stored with, when
     * its input name is another.
     *
     * @param  class-string<BlockData>  $class
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function withInputNames(string $class, array $values): array
    {
        foreach (app(DataConfig::class)->getDataClass($class)->properties as $property) {
            $inputName = $property->inputMappedName ?? $property->name;

            foreach ([$property->name, $property->outputMappedName ?? $property->name] as $name) {
                if ($name !== $inputName && array_key_exists($name, $values)) {
                    $values = [$inputName => $values[$name], ...$values];
                    unset($values[$name]);
                }
            }
        }

        return $values;
    }

    /**
     * Whether the type was changed and the data is still that of the old type.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function isDataOfAnotherType(Model $model, string $key, array $attributes): bool
    {
        return $model->exists
            && $model->getRawOriginal($this->typeAttribute) !== ($attributes[$this->typeAttribute] ?? null)
            && $model->getRawOriginal($key) === ($attributes[$key] ?? null);
    }

    /**
     * Compares the stored JSON by content, so that a database that reformats
     * JSON (MySQL reorders keys and adds spaces) does not mark blocks dirty.
     */
    public function compare(Model $model, string $key, mixed $firstValue, mixed $secondValue): bool
    {
        return $this->decode($firstValue) == $this->decode($secondValue);
    }

    /**
     * Encodes the shared fields and queues the translated ones on the model.
     */
    private function store(Model $model, BlockData $block): string
    {
        if (! $block instanceof TranslatableBlockData) {
            return $block->toJson(self::JSON_FLAGS);
        }

        $translatable = $this->translatableModel($model, $block::class);
        $fields = $block::translatableFields();
        $values = $block->toArray();

        $translatable->queueBlockTranslation($translatable->getBlockLocale(), $this->only($values, $fields));

        return json_encode(array_diff_key($values, array_flip($fields)), self::JSON_FLAGS);
    }

    /**
     * The shared fields plus the translated fields in a locale, each falling
     * back to the fallback locale, in the current shape of the class. For an
     * outdated block every locale is migrated before falling back, since the
     * stored fields may have other names.
     *
     * @param  class-string<TranslatableBlockData>  $class
     * @param  array<string, mixed>  $shared
     * @return array<string, mixed>
     */
    private function translatedPayload(Block $model, string $class, string $locale, array $shared): array
    {
        $fields = $class::translatableFields();
        $version = $model->storedBlockDataVersion($class);

        if ($version >= $class::version()) {
            return [...$shared, ...$model->translatedBlockPayload($locale, $fields)];
        }

        $fallbackLocale = Locales::fallback();
        $payload = $class::migrate([...$shared, ...$model->blockTranslationPayload($locale)], $version);
        $fallback = $locale === $fallbackLocale ? [] : $class::migrate([...$shared, ...$model->blockTranslationPayload($fallbackLocale)], $version);

        foreach ($fields as $field) {
            $payload[$field] = $payload[$field] ?? $fallback[$field] ?? null;

            if ($payload[$field] === null) {
                unset($payload[$field]);
            }
        }

        return $payload;
    }

    /**
     * Migrates a payload stored with an older version of the block class.
     *
     * @param  class-string<BlockData>  $class
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function upgrade(Model $model, string $class, array $payload): array
    {
        $version = $model instanceof Block ? $model->storedBlockDataVersion($class) : $class::version();

        return $version < $class::version() ? $class::migrate($payload, $version) : $payload;
    }

    /**
     * Fills the #[FromRelation] properties loaded on the block model; leaves
     * the others unset.
     */
    private function withRelations(Model $model, BlockData $block): BlockData
    {
        if ($model instanceof Block) {
            $model->applyBlockRelations($block);

            return $block;
        }

        foreach (array_keys(BlockRelations::for($block::class)) as $property) {
            unset($block->{$property});
        }

        return $block;
    }

    /**
     * @param  class-string<BlockData>  $class
     */
    private function translatableModel(Model $model, string $class): Block
    {
        if (! $model instanceof Block) {
            throw InvalidBlockData::modelWithoutTranslations($model::class, $class);
        }

        return $model;
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    private function only(array $values, array $fields): array
    {
        return array_intersect_key($values, array_flip($fields));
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
