---
name: laravel-blocks-development
description: "Create and work with brunoscode/laravel-blocks content blocks. Use when adding or changing a class that extends BlockData or TranslatableBlockData, or when working with the #[Block], #[Translatable] or #[FromRelation] attributes, the HasBlocks trait, the Block model, block translations, version() and migrate(), config/blocks.php, or the make:block and blocks:* Artisan commands."
---

# Laravel Blocks

Each block type is a laravel-data class. The class defines the fields, casts and validation rules; the `blocks` table stores them as JSON in `data`, and `type` holds the key of the class. Do not add a column or a type enum for a new block: add a class.

## Create a block

```bash
php artisan make:block Hero                 # App\Blocks\HeroBlock, key "hero"
php artisan make:block Hero --translatable  # extends TranslatableBlockData
```

```php
use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\TranslatableBlockData;
use Spatie\LaravelData\Attributes\Validation\Max;

#[Block('hero', label: 'Hero', icon: 'heroicon-o-photo', category: 'Layout')]
final class HeroBlock extends TranslatableBlockData
{
    public function __construct(
        #[Translatable, Max(255)]
        public ?string $title = null,
        #[Max(255)]
        public ?string $link = null,
        public TextVariant $text_variant = TextVariant::Light,
    ) {}
}
```

- Extend `BlockData` when nothing is translated. `TranslatableBlockData` needs `blocks:install-translations` to have been run in the project.
- The key is stored in `blocks.type`: changing it needs a data migration.
- Everything laravel-data supports works: enums, validation attributes, `rules()`, `messages()`, nested `Data` and collections of them.
- Classes in the `blocks.discover` folders (`app/Blocks` by default) are registered automatically. Register others in `blocks.blocks` or with `Blocks::register()`.
- If a new class is not found, a stale cache is the usual cause: run `php artisan blocks:clear`. `php artisan optimize` rebuilds the cache.

## Store and read

Owners use the `BrunosCode\Blocks\Concerns\HasBlocks` trait, which adds `blocks()` ordered by `sort_order`.

```php
$page->blocks()->create(['data' => new SpacerBlock(height: 80)]);                // type comes from the class
$page->blocks()->create(['type' => 'spacer', 'data' => ['height' => 80]]);       // type before data

$block->data;          // the block class
$block->blockType();   // 'spacer'
```

- With an array, put `type` before `data`: the cast needs it to pick the class. Otherwise it throws `InvalidBlockData`.
- Leave `sort_order` out to append the block after the last one of its owner.
- To change some fields, assign an array with only those: the others keep their value. Give `null` to clear one. Assign a `BlockData` object to replace the whole block.

```php
$block->data = ['link' => '/contacts'];
$block->save();
```

- Do not use `saveQuietly()`, `withoutEvents()`, seeders with `WithoutModelEvents` or query updates on blocks: they skip the validation and `sort_order`, and lose the translations, which are written by model events.
- Mapped properties (`#[MapName]` and the like) can be assigned by any of their names. `putTranslation()` and `migrate()` use the stored one, the output name.
- Deleting the owner leaves its blocks: delete them in its `deleting` event (`forceDeleting` when it uses soft deletes).
- `replicate()` does not copy the translations: call `putTranslation()` on the copy for each of `$block->blockTranslations`, and leave `sort_order` out.
- After a change of `type`, the stored translations of the old type stay: a field with the same name keeps its value.
- Saving only a translation does not change `updated_at`: call `touch()` when a cache depends on it.
- A `type` without a registered class reads as an `UnknownBlock` with the raw `payload`. Handle it when you render.
- To add relations, media or soft deletes, extend `BrunosCode\Blocks\Models\Block` and set `blocks.model`.

## Translations

`#[Translatable]` properties are stored in `block_translations`, one row per locale. All the others are stored once in `blocks.data`. A nested `Data` or a list marked `#[Translatable]` is translated as a whole.

```php
$page->blocks()->withTranslations('en')->get();   // loads 'en' and the fallback locale

$block->data->title;                 // in the block locale: the app one, or setBlockLocale()
$block->dataFor('en')->title;        // in another locale

$block->putTranslation('en', ['title' => 'Welcome'])->save();   // merged with the stored values
$block->blockTranslationPayload('en');                          // what is stored, without fallback
```

- Always query with `withTranslations($locale)` when you show many blocks, to avoid one query per block. Without a locale it loads them all.
- A field missing or `null` in a locale falls back to `blocks.fallback_locale`. An empty string is a value and does not fall back.
- Set `blocks.locales` in a multilingual project: when it is `null`, the allowed locales change with `app()->setLocale()`.
- `$block->data` is kept after the first read: if the app locale changes later, use `setBlockLocale()` or `dataFor()`.
- A value equal to the fallback one, assigned through `data`, is not stored in the locale. Use `putTranslation()` to store it, and give it `null` to remove a field.
- `putTranslation()` accepts only `#[Translatable]` fields and the locales in `blocks.locales`.

## Related models

Store the key in a normal property and declare the model in a separate one, outside the constructor:

```php
#[Block('products')]
class ProductsBlock extends BlockData
{
    /** @var Collection<int, Product> */
    #[FromRelation(Product::class, key: 'product_ids', with: ['media'])]
    public Collection $products;          // loaded in the order of product_ids, never stored

    /**
     * @param  list<int>  $product_ids
     */
    public function __construct(
        #[Present]
        public array $product_ids = [],
    ) {}

    /** Constraints of the relation queries, keyed by property. */
    public static function eagerLoad(): array
    {
        return ['products' => fn (Builder $query) => $query->where('is_published', true)];
    }
}
```

- The key must be a property of the block class, not `#[Translatable]`. `#[FromRelation]` does not work in a nested `Data`.
- For a single key, type the property as the nullable model: `public ?Category $category = null;`.
- Load the models with `->withBlockRelations()` on the query, or `loadBlockRelations()` on a block or a collection. One query per relation, for all the blocks.
- `BlockRelationNotLoaded` means that a query misses `withBlockRelations()`. Fix the query; do not turn off `blocks.relations.throw_when_not_loaded`.
- Missing models are skipped, because there is no foreign key. `php artisan blocks:check-relations` lists their keys.

## Change the stored shape

- **Add a field**: give it a default (or make it nullable), so the stored blocks stay valid. Nothing else is needed. Without a default, reading the stored blocks throws `CannotCreateData`.
- **Rename, move or split a field**: raise `version()` and convert the old payload in `migrate()`. Do not write SQL on the JSON.

```php
public static function version(): int
{
    return 2;
}

public static function migrate(array $payload, int $fromVersion): array
{
    if ($fromVersion < 2 && array_key_exists('quote', $payload)) {
        $payload['text'] = $payload['quote'];
        unset($payload['quote']);
    }

    return $payload;
}
```

Old blocks are converted when read and rewritten at the next save. `php artisan blocks:upgrade` rewrites them all, except those in the trash: keep the old steps of `migrate()`. `migrate()` receives the shared fields plus one locale, and some translated fields may be missing: check every key before moving it.

## Validation

With `blocks.validate_on_save` (on by default), an array assigned to `data` is validated right away, and the whole block is validated on save, in each changed locale merged with the fallback one. Both throw a `ValidationException`. Put the rules in the class, not in the callers.

## Testing

- Create blocks through the owner (`$page->blocks()->create([...])`) and read them back with `fresh()`.
- MySQL reorders the keys of stored JSON: compare arrays read from the database with `toEqual()`, not `toBe()`.
