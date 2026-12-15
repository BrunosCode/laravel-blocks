<?php

namespace BrunosCode\Blocks;

use BrunosCode\Blocks\Attributes\Translatable;
use Spatie\LaravelData\Support\DataConfig;
use Spatie\LaravelData\Support\DataProperty;

/**
 * Base class for block types with translated fields. Properties marked
 * #[Translatable] are stored per locale in the block_translations table,
 * the others in the block's own `data` column. Requires the translations
 * to be installed with `php artisan blocks:install-translations`.
 */
abstract class TranslatableBlockData extends BlockData
{
    /**
     * Keys of the #[Translatable] properties, as they appear in the stored JSON.
     *
     * @return list<string>
     */
    public static function translatableFields(): array
    {
        return app(DataConfig::class)
            ->getDataClass(static::class)
            ->properties
            ->filter(fn (DataProperty $property): bool => $property->attributes->has(Translatable::class))
            ->map(fn (DataProperty $property): string => $property->outputMappedName ?? $property->name)
            ->values()
            ->all();
    }
}
