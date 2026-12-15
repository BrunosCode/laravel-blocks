<?php

namespace BrunosCode\Blocks\Models\Concerns;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Support\Locales;
use BrunosCode\Blocks\TranslatableBlockData;

/**
 * Stores the version() of the block class with the data. Blocks stored with an
 * older version are migrated on read, and rewritten in the current shape (the
 * shared data and every locale) the next time they are saved.
 */
trait VersionsBlockData
{
    /**
     * Upgrades, then validates, so that validation sees the current shape.
     */
    public static function bootVersionsBlockData(): void
    {
        static::saving(function (self $block): void {
            $block->upgradeBlockData();
            $block->validateBlockData();
        });
    }

    /**
     * The version the data was stored with; the current one for unsaved data.
     *
     * @param  class-string<BlockData>  $class
     */
    public function storedBlockDataVersion(string $class): int
    {
        return (int) ($this->attributes['data_version'] ?? $class::version());
    }

    protected function upgradeBlockData(): void
    {
        $class = app(BlockRegistry::class)->classFor($this->getAttribute('type'));

        if ($class === null) {
            return;
        }

        $version = $this->storedBlockDataVersion($class);

        if (! $this->exists || $this->isDirty('type') || $version >= $class::version()) {
            $this->attributes['data_version'] = $class::version();

            return;
        }

        // Also serializes a `data` object read (and so migrated) in memory.
        $isDataDirty = $this->isDirty('data');
        $original = $this->getRawOriginal('data');
        $stored = $original === null ? [] : (array) json_decode((string) $original, true, flags: JSON_THROW_ON_ERROR);

        $shared = is_subclass_of($class, TranslatableBlockData::class)
            ? $this->upgradeBlockTranslations($class, $stored, $version)
            : $class::migrate($stored, $version);

        if (! $isDataDirty && $original !== null) {
            $this->attributes['data'] = json_encode($shared, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }

        $this->attributes['data_version'] = $class::version();
        unset($this->classCastCache['data']);
    }

    /**
     * Migrates every stored locale and returns the migrated shared fields.
     *
     * @param  class-string<TranslatableBlockData>  $class
     * @param  array<string, mixed>  $stored
     * @return array<string, mixed>
     */
    protected function upgradeBlockTranslations(string $class, array $stored, int $version): array
    {
        $fields = array_flip($class::translatableFields());
        $shared = null;

        foreach ($this->blockTranslations()->get() as $translation) {
            $migrated = $class::migrate([...$stored, ...$translation->data ?? []], $version);
            $this->replaceBlockTranslation($translation->locale, array_intersect_key($migrated, $fields));

            if ($shared === null || $translation->locale === Locales::fallback()) {
                $shared = array_diff_key($migrated, $fields);
            }
        }

        return $shared ?? array_diff_key($class::migrate($stored, $version), $fields);
    }
}
