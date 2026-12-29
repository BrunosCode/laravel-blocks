<?php

namespace BrunosCode\Blocks\Models\Concerns;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Casts\BlockDataCast;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Models\BlockTranslation;
use BrunosCode\Blocks\Support\BlockRegistry;
use BrunosCode\Blocks\Support\InputNames;
use BrunosCode\Blocks\Support\Locales;
use BrunosCode\Blocks\TranslatableBlockData;
use BrunosCode\Blocks\UnknownBlock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

/**
 * Reads and writes the translated fields of blocks whose class extends
 * TranslatableBlockData. Method names avoid those of spatie/laravel-translatable
 * (translations(), setLocale(), translate()…), so an app can extend the model
 * while it still uses that package.
 */
trait HasBlockTranslations
{
    /**
     * Translated values set but not saved yet, by locale.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $pendingBlockTranslations = [];

    /**
     * Translated values as last read or written through `data`, by locale.
     * Saving writes only what differs from them, so fallback values that were
     * merely read are never copied into another locale.
     *
     * @var array<string, array<string, mixed>>
     */
    protected array $blockTranslationSnapshots = [];

    /**
     * Locales whose stored translation is replaced, not merged, on save.
     *
     * @var array<string, true>
     */
    protected array $replacedBlockTranslationLocales = [];

    protected ?string $blockLocale = null;

    /**
     * Locales present in the loaded blockTranslations relation; null when every
     * locale was loaded.
     *
     * @var list<string>|null
     */
    protected ?array $loadedBlockTranslationLocales = null;

    public static function bootHasBlockTranslations(): void
    {
        static::saved(function (self $block): void {
            $block->persistPendingBlockTranslations();
        });
    }

    /**
     * @return HasMany<BlockTranslation, $this>
     */
    public function blockTranslations(): HasMany
    {
        return $this->hasMany(BlockTranslation::class, 'block_id');
    }

    /**
     * Eager loads the translations. With a locale, loads only that locale and
     * the fallback locale, and reads `data` in that locale.
     *
     * @param  Builder<static>  $query
     */
    public function scopeWithTranslations(Builder $query, ?string $locale = null): void
    {
        if ($locale === null) {
            $query->with('blockTranslations');

            return;
        }

        $locales = array_values(array_unique([$locale, Locales::fallback()]));

        $query
            ->with(['blockTranslations' => fn (HasMany $translations) => $translations->whereIn('locale', $locales)])
            ->afterQuery(function (Collection $blocks) use ($locale, $locales): void {
                foreach ($blocks as $block) {
                    if ($block instanceof self) {
                        $block->readTranslationsIn($locale, $locales);
                    }
                }
            });
    }

    /**
     * @param  list<string>  $loadedLocales
     */
    protected function readTranslationsIn(string $locale, array $loadedLocales): void
    {
        $this->setBlockLocale($locale);
        $this->loadedBlockTranslationLocales = $loadedLocales;
    }

    /**
     * Sets the locale `data` is read and written in. Defaults to the app locale.
     */
    public function setBlockLocale(string $locale): static
    {
        $this->blockLocale = $locale;
        unset($this->classCastCache['data']);

        return $this;
    }

    public function getBlockLocale(): string
    {
        return $this->blockLocale ?? app()->getLocale();
    }

    /**
     * The block data in the given locale, without changing the block locale.
     */
    public function dataFor(string $locale): BlockData|UnknownBlock|null
    {
        return (new BlockDataCast)->read($this, $this->attributes['data'] ?? null, $this->attributes, $locale);
    }

    /**
     * Sets translated fields for a locale, saved with the block. An array is
     * merged into the existing translation; a block object sets all its
     * translated fields.
     *
     * @param  array<string, mixed>|TranslatableBlockData  $data
     */
    public function putTranslation(string $locale, array|TranslatableBlockData $data): static
    {
        $class = $this->translatableBlockClass();

        if (! in_array($locale, Locales::available(), true)) {
            throw InvalidBlockData::localeNotAllowed($locale, Locales::available());
        }

        if ($data instanceof TranslatableBlockData) {
            if (! $data instanceof $class) {
                throw InvalidBlockData::typeMismatch((string) $this->blockType(), $data::class, app(BlockRegistry::class)->keyFor($class));
            }

            $data = array_intersect_key($data->toArray(), array_flip($class::translatableFields()));
        }

        $notTranslatable = array_diff(array_keys($data), $class::translatableFields());

        if ($notTranslatable !== []) {
            throw InvalidBlockData::notTranslatableFields($class, $notTranslatable);
        }

        $this->pendingBlockTranslations[$locale] = [...$this->pendingBlockTranslations[$locale] ?? [], ...$data];
        unset($this->classCastCache['data'], $this->blockTranslationSnapshots[$locale]);

        return $this;
    }

    /**
     * The translated fields for a locale, each one falling back to the
     * fallback locale when missing or null.
     *
     * @param  list<string>  $fields
     * @return array<string, mixed>
     *
     * @internal Used by BlockDataCast.
     */
    public function translatedBlockPayload(string $locale, array $fields): array
    {
        $fallbackLocale = Locales::fallback();
        $primary = $this->blockTranslationPayload($locale);
        $secondary = $locale === $fallbackLocale ? [] : $this->blockTranslationPayload($fallbackLocale);
        $payload = [];

        foreach ($fields as $field) {
            $value = $primary[$field] ?? $secondary[$field] ?? null;

            if ($value !== null) {
                $payload[$field] = $value;
            }
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $values
     *
     * @internal Used by BlockDataCast.
     */
    public function rememberBlockTranslation(string $locale, array $values): void
    {
        $this->blockTranslationSnapshots[$locale] = $values;
    }

    /**
     * Queues the translated values that differ from what was last read in
     * that locale.
     *
     * @param  array<string, mixed>  $values
     *
     * @internal Used by BlockDataCast.
     */
    public function queueBlockTranslation(string $locale, array $values): void
    {
        $snapshot = $this->blockTranslationSnapshots[$locale] ?? null;
        $changed = [];

        foreach ($values as $field => $value) {
            $isUnchanged = $snapshot !== null && array_key_exists($field, $snapshot) && $snapshot[$field] == $value;

            if (! $isUnchanged && ($value !== null || $snapshot !== null)) {
                $changed[$field] = $value;
            }
        }

        if ($changed === []) {
            return;
        }

        $this->pendingBlockTranslations[$locale] = [...$this->pendingBlockTranslations[$locale] ?? [], ...$changed];
        $this->blockTranslationSnapshots[$locale] = [...$snapshot ?? [], ...$changed];
    }

    /**
     * Replaces the stored translation of a locale with the given values on
     * save, keeping the unsaved changes on top.
     *
     * @param  array<string, mixed>  $values
     *
     * @internal Used by VersionsBlockData.
     */
    public function replaceBlockTranslation(string $locale, array $values): void
    {
        $this->pendingBlockTranslations[$locale] = [...$values, ...$this->pendingBlockTranslations[$locale] ?? []];
        $this->replacedBlockTranslationLocales[$locale] = true;
    }

    /**
     * Validates the block as it will be stored: the shared fields with the
     * block locale when `data` changed, and with every locale that has
     * unsaved translations.
     *
     * @throws ValidationException
     */
    protected function validateBlockData(): void
    {
        if (! config('blocks.validate_on_save', true)) {
            return;
        }

        // Serializes a cached `data` object, which also queues its translated fields.
        $attributes = $this->getAttributes();
        $class = app(BlockRegistry::class)->classFor($attributes['type'] ?? null);
        $isDataDirty = $this->isDirty('data');

        if ($class === null || ($attributes['data'] ?? null) === null) {
            return;
        }

        $shared = (array) json_decode((string) $attributes['data'], true, flags: JSON_THROW_ON_ERROR);

        if (! is_subclass_of($class, TranslatableBlockData::class)) {
            if ($isDataDirty) {
                $class::validate(InputNames::apply($class, $shared));
            }

            return;
        }

        $locales = array_keys($this->pendingBlockTranslations);

        if ($isDataDirty) {
            $locales[] = $this->getBlockLocale();
        }

        foreach (array_unique($locales) as $locale) {
            $class::validate(InputNames::apply($class, [...$shared, ...$this->translatedBlockPayload($locale, $class::translatableFields())]));
        }
    }

    protected function persistPendingBlockTranslations(): void
    {
        if ($this->pendingBlockTranslations === []) {
            return;
        }

        foreach ($this->pendingBlockTranslations as $locale => $values) {
            $translation = $this->blockTranslations()->firstOrNew(['locale' => $locale]);
            $stored = isset($this->replacedBlockTranslationLocales[$locale]) ? [] : $translation->data ?? [];
            $translation->data = array_filter(
                [...$stored, ...$values],
                fn (mixed $value): bool => $value !== null,
            );
            $translation->save();
        }

        $this->pendingBlockTranslations = [];
        $this->replacedBlockTranslationLocales = [];
        $this->loadedBlockTranslationLocales = null;
        $this->unsetRelation('blockTranslations');
    }

    /**
     * The stored translation of a locale with its unsaved changes, without
     * fallback.
     *
     * @return array<string, mixed>
     *
     * @internal Used by BlockDataCast.
     */
    public function blockTranslationPayload(string $locale): array
    {
        return [
            ...$this->storedBlockTranslation($locale)->data ?? [],
            ...$this->pendingBlockTranslations[$locale] ?? [],
        ];
    }

    protected function storedBlockTranslation(string $locale): ?BlockTranslation
    {
        if (! $this->exists) {
            return null;
        }

        $isLoaded = $this->relationLoaded('blockTranslations')
            && ($this->loadedBlockTranslationLocales === null || in_array($locale, $this->loadedBlockTranslationLocales, true));

        if (! $isLoaded && $this->relationLoaded('blockTranslations')) {
            $translation = $this->blockTranslations()->where('locale', $locale)->first();
            $this->loadedBlockTranslationLocales[] = $locale;

            if ($translation !== null) {
                $this->blockTranslations->push($translation);
            }

            return $translation;
        }

        return $this->blockTranslations->firstWhere('locale', $locale);
    }

    /**
     * @return class-string<TranslatableBlockData>
     */
    protected function translatableBlockClass(): string
    {
        $type = $this->blockType();
        $class = app(BlockRegistry::class)->classFor($type);

        if ($class === null || ! is_subclass_of($class, TranslatableBlockData::class)) {
            throw InvalidBlockData::notTranslatableType($type);
        }

        return $class;
    }
}
