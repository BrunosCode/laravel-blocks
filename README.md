# Laravel Blocks

> Typed, validated content blocks for Laravel: one [laravel-data](https://spatie.be/docs/laravel-data) class per block type, stored as flat JSON.

[![Latest Version on Packagist](https://img.shields.io/packagist/v/brunoscode/laravel-blocks.svg?style=flat-square)](https://packagist.org/packages/brunoscode/laravel-blocks)
[![GitHub Tests Action Status](https://img.shields.io/github/actions/workflow/status/BrunosCode/laravel-blocks/run-tests.yml?branch=main&label=tests&style=flat-square)](https://github.com/BrunosCode/laravel-blocks/actions?query=workflow%3Arun-tests+branch%3Amain)
[![GitHub Code Style Action Status](https://img.shields.io/github/actions/workflow/status/BrunosCode/laravel-blocks/fix-php-code-style-issues.yml?branch=main&label=code%20style&style=flat-square)](https://github.com/BrunosCode/laravel-blocks/actions?query=workflow%3A"Fix+PHP+code+style+issues"+branch%3Amain)
[![PHPStan](https://img.shields.io/github/actions/workflow/status/BrunosCode/laravel-blocks/phpstan.yml?branch=main&label=phpstan&style=flat-square)](https://github.com/BrunosCode/laravel-blocks/actions?query=workflow%3APHPStan+branch%3Amain)
[![Total Downloads](https://img.shields.io/packagist/dt/brunoscode/laravel-blocks.svg?style=flat-square)](https://packagist.org/packages/brunoscode/laravel-blocks)
[![License](https://img.shields.io/packagist/l/brunoscode/laravel-blocks.svg?style=flat-square)](LICENSE.md)

> [!WARNING]
> Early development (`0.x`). The API may change before `1.0`.

Page builders usually store blocks either as one wide table with a column for every possible field, or as untyped JSON validated only by the admin form. This package gives every block type its own class: the class defines the shape of the block, its validation rules and its casts, and the `data` column is read back as an instance of that class, picked from the `type` column.

```
blocks
┌────┬────────────────┬───────┬──────────────────────────────────────┐
│ id │ blockable      │ type  │ data (json)                          │
├────┼────────────────┼───────┼──────────────────────────────────────┤
│  1 │ Page #3        │ hero  │ {"link": "/contatti", …}             │──▶ HeroBlock
│  2 │ Page #3        │ table │ {}                                   │──▶ TableBlock
└────┴────────────────┴───────┴──────────────────────────────────────┘

block_translations (optional)
┌──────────┬────────┬──────────────────────────────────────┐
│ block_id │ locale │ data (json)                          │
├──────────┼────────┼──────────────────────────────────────┤
│        1 │ it     │ {"title": "Benvenuti", …}            │
│        1 │ en     │ {"title": "Welcome"}                 │
└──────────┴────────┴──────────────────────────────────────┘
```

The core depends only on Laravel and laravel-data. It does not know about Filament, Inertia or any frontend: forms, rendering and the data sent to the browser stay in your app.

## Table of Contents

- [Requirements](#requirements)
- [Installation](#installation)
- [Quick Start](#quick-start)
- [Defining a Block](#defining-a-block)
- [Storing and Reading Blocks](#storing-and-reading-blocks)
- [Translations](#translations)
- [Related Models](#related-models)
- [Schema Versions](#schema-versions)
- [Validation](#validation)
- [Registry and Facade](#registry-and-facade)
- [Unknown Block Types](#unknown-block-types)
- [Configuration](#configuration)
- [Roadmap](#roadmap)
- [Laravel Boost](#laravel-boost)
- [Testing](#testing)
- [Changelog](#changelog)
- [Credits](#credits)
- [Contributing](#contributing)
- [License](#license)

## Requirements

| Laravel | PHP | laravel-data |
|---------|-----|--------------|
| 13.x | 8.3, 8.4, 8.5 | ^4.23 |
| 12.x | 8.3, 8.4, 8.5 | ^4.23 |

## Installation

```bash
composer require brunoscode/laravel-blocks
```

Publish the config file and the migration, then migrate:

```bash
php artisan vendor:publish --tag="blocks-config"
php artisan vendor:publish --tag="blocks-migrations"
php artisan migrate
```

Or do all of it in one go with `php artisan blocks:install`.

The migration creates a `blocks` table with a `blockable` morph, an indexed `type` string, a nullable `data` JSON column, `data_version` (the schema version the data was stored with), `sort_order` and timestamps. The morph uses integer keys: if the models that own blocks have UUIDs or ULIDs, change `morphs()` to `uuidMorphs()` or `ulidMorphs()` before you migrate.

For a multilingual site, install the translations as well (see [Translations](#translations)):

```bash
php artisan blocks:install-translations
```

## Quick Start

Define a block, in `app/Blocks`:

```php
namespace App\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;
use Spatie\LaravelData\Attributes\Validation\Max;

#[Block('quote', label: 'Quote')]
class QuoteBlock extends BlockData
{
    public function __construct(
        #[Max(500)]
        public string $text,
        public ?string $author = null,
    ) {}
}
```

Add the `HasBlocks` trait to the model that owns the blocks, then store and read them:

```php
$page->blocks()->create([
    'type' => 'quote',
    'data' => ['text' => 'Less, but better.', 'author' => 'Dieter Rams'],
]);

$page->blocks->first()->data;       // QuoteBlock instance
$page->blocks->first()->data->text; // 'Less, but better.'
```

## Defining a Block

A block is a laravel-data class that extends `BlockData` and carries the `#[Block]` attribute. The attribute key is the value stored in the `type` column.

```php
namespace App\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;

#[Block('spacer', label: 'Spacer')]
final class SpacerBlock extends BlockData
{
    public function __construct(
        public int $height = 40,
    ) {}
}
```

A block with translated text extends `TranslatableBlockData` instead and marks the translated properties with `#[Translatable]` (see [Translations](#translations)):

```php
namespace App\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\TranslatableBlockData;
use Spatie\LaravelData\Attributes\Validation\Max;

#[Block('hero', label: 'Hero', icon: 'heroicon-o-photo', category: 'Layout')]
final class HeroBlock extends TranslatableBlockData
{
    public function __construct(
        #[Translatable, Max(255)]
        public string $title,
        #[Translatable]
        public ?string $subtitle = null,
        #[Max(255)]
        public ?string $link = null,
        public TextVariant $text_variant = TextVariant::Light,
    ) {}
}
```

Everything laravel-data supports works here: typed properties, enums, validation attributes, nested `Data` objects and collections of them (rows of a table, items of a list). `label`, `icon` and `category` are metadata for admin panels and builders; the core only stores and exposes them.

Create one with:

```bash
php artisan make:block Hero                 # App\Blocks\HeroBlock, key "hero"
php artisan make:block Hero --translatable  # extends TranslatableBlockData
```

Classes in `app/Blocks` are registered automatically: every non-abstract `BlockData` with a `#[Block]` attribute, subfolders included. Other folders can be added to `blocks.discover` (namespace => directory), and single classes to `blocks.blocks`:

```php
'blocks' => [
    Vendor\Package\Blocks\MapBlock::class,
],

'discover' => [
    'App\\Blocks' => app_path('Blocks'),
],
```

In production, cache the discovered classes so the folders are not scanned on every request. `php artisan optimize` and `optimize:clear` do it for you:

```bash
php artisan blocks:cache   # writes bootstrap/cache/blocks.php
php artisan blocks:clear
```

## Storing and Reading Blocks

Models that own blocks use the `HasBlocks` trait, which adds a `blocks()` relation ordered by `sort_order`:

```php
use BrunosCode\Blocks\Concerns\HasBlocks;

class Page extends Model
{
    use HasBlocks;
}
```

`BrunosCode\Blocks\Models\Block` casts `data` with `BlockDataCast`. You can assign either a `BlockData` object or a plain array:

```php
use BrunosCode\Blocks\Models\Block;

// From an object: the `type` column is filled from the class.
$page->blocks()->create([
    'data' => new SpacerBlock(height: 80),
]);

// From an array: set `type` first, so the cast knows which class to use.
Block::create([
    'blockable_type' => Page::class,
    'blockable_id' => $page->id,
    'type' => 'spacer',
    'data' => ['height' => 80],
]);

$block->data;         // SpacerBlock instance
$block->data->height; // 80
```

The JSON is stored flat, without laravel-data's `{type, data}` envelope, because the type already has its own column:

```json
{"height": 80}
```

Things to know:

- An assigned array changes only the fields it gives: the others keep their value, shared or translated. Give `null` to clear a field. To replace the whole block, assign a `BlockData` object.
- Assigning a `BlockData` whose key does not match an already set `type` throws `InvalidBlockData`.
- Assigning an array when `type` is empty or unknown throws `InvalidBlockData`. With mass assignment, put `type` before `data`.
- The cast compares stored JSON by content, so a database that reformats JSON (MySQL reorders keys) does not mark blocks as dirty.
- Properties renamed with `#[MapName]`, `#[MapInputName]` or `#[MapOutputName]` can be given by any of their names. The JSON holds the output name, which is also the one that `putTranslation()` and `migrate()` use.
- Changing a value on the object works too: `$block->data->height = 60; $block->save();`.
- `data` is `null` until something is assigned to it, also when the block already has translations.
- A new block without a `sort_order` goes after the last block of the same owner; an explicit `sort_order`, 0 included, is kept.
- `Block::query()->ofType('hero', 'table')` filters by type; `$block->blockable` returns the owner.

### Model Events

Translations, validation, `sort_order` and schema versions rely on model events. `saveQuietly()`, `Block::withoutEvents()` and seeders with the `WithoutModelEvents` trait skip all of them: **the translated fields are lost**, and the data is stored without validation. Query updates (`Block::query()->update([...])`) skip them too.

Saving only a translation does not change the `updated_at` of the block. If you cache pages by that date, call `$block->touch()` as well.

### Deleting the Owner

Deleting a model does not delete its blocks: there is no foreign key on a morph. Do it in the owner if you need it:

```php
protected static function booted(): void
{
    static::deleting(fn (Page $page) => $page->blocks()->get()->each->delete());
}
```

With soft deletes on the owner, use `forceDeleting` to keep the blocks of a page in the trash.

### Copying a Block

`replicate()` does not copy the translations, which are in another table. Copy them too; without its `sort_order`, the copy goes last:

```php
$copy = $block->replicate(['sort_order']);

foreach ($block->blockTranslations as $translation) {
    $copy->putTranslation($translation->locale, $translation->data);
}

$copy->save();
```

If the block has an outdated [schema version](#schema-versions), save it before you copy it.

### Changing the Type

Assign the new `type` first, then its `data`. The shared fields of the old type are dropped. The stored translations are not: fields with the same name keep their value, and the others stay in `block_translations`, unused.

### Your Own Model

To add relations or media, extend the model in your app and point `blocks.model` to it, so `HasBlocks` and the translations use it:

```php
class Block extends \BrunosCode\Blocks\Models\Block implements HasMedia
{
    use InteractsWithMedia;

    public function wines(): BelongsToMany
    {
        return $this->belongsToMany(Wine::class);
    }
}
```

## Translations

Translations are opt-in twice: per project and per block type.

**Per project.** `blocks:install` does not create any translation table. A multilingual project runs:

```bash
php artisan blocks:install-translations
```

It publishes the `block_translations` migration (one row per block and locale, unique on `block_id` + `locale`, deleted with the block) and sets `translations.enabled` to `true` in `config/blocks.php`. Registering a `TranslatableBlockData` while translations are not enabled throws `InvalidBlockData`.

**Set `blocks.locales`** in a multilingual project. When it is `null`, the locales are the app locale and the fallback one, and `app()->setLocale()` changes the first: on a request in Italian, `putTranslation('en', …)` could be refused.

**Per block type.** Only classes that extend `TranslatableBlockData` use the table. Their `#[Translatable]` properties are stored in `block_translations` for each locale; every other property stays in `blocks.data`, once for all locales. Properties keep plain types (`string`, `?string`), so laravel-data validates them as usual, one locale at a time. A nested `Data` or a collection marked `#[Translatable]` is translated as a whole.

### Reading

`$block->data` is built in the block locale: the app locale, unless you call `setBlockLocale()`. Each translated field falls back to the fallback locale when it is missing in the requested one. An empty string is a value and does not fall back.

The object is kept after the first read: if the app locale changes later, for example while sending emails in many languages, call `setBlockLocale()` or use `dataFor()`.

```php
// Loads only the 'en' and fallback translations: 2 queries for any number of blocks.
$blocks = $page->blocks()->withTranslations('en')->get();

$blocks->first()->data->title;           // 'Welcome', or the fallback value
$blocks->first()->dataFor('de')->title;  // another locale, loaded on demand

Block::query()->withTranslations()->get(); // every locale, e.g. for an admin form
```

### Writing

```php
// Written in the block locale: shared fields to `data`, translated fields to that locale.
$block = $page->blocks()->create([
    'type' => 'hero',
    'data' => ['title' => 'Benvenuti', 'link' => '/contatti'],
]);

// Another locale: an array is merged into the existing translation.
$block->putTranslation('en', ['title' => 'Welcome'])->save();

// Editing in a locale writes only the fields that changed in it.
$block->setBlockLocale('en');
$block->data = HeroBlock::from([...$block->data->toArray(), 'subtitle' => 'Valpolicella wines']);
$block->save();
```

Reading a block in a locale and saving it does not copy fallback values into that locale. For the same reason, assigning to `data` a value equal to the fallback one stores nothing, and the field follows the fallback when that changes: use `putTranslation()` to store it anyway.

Give `null` to `putTranslation()` to remove a field from a locale. It refuses fields that are not `#[Translatable]` and locales outside `blocks.locales`.

The method names (`blockTranslations()`, `setBlockLocale()`, `putTranslation()`, `dataFor()`) do not clash with spatie/laravel-translatable, so an app model can extend `Block` while it still uses `HasTranslations` during a migration.

## Related Models

A block stores the keys of the models it shows (a category, a list of products) and declares the models with `#[FromRelation]`. The models are loaded for all the blocks at once, with one query per relation:

```php
use BrunosCode\Blocks\Attributes\FromRelation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

#[Block('wine_list')]
class WineListBlock extends BlockData
{
    public ?int $category_id = null;                    // stored in `data`

    #[FromRelation(Category::class, key: 'category_id', with: ['wines'])]
    public ?Category $category = null;                  // loaded, never stored
}

#[Block('wine_selection')]
class WineSelectionBlock extends BlockData
{
    /** @var list<int> */
    public array $wine_ids = [];

    /** @var Collection<int, Wine> */
    #[FromRelation(Wine::class, key: 'wine_ids')]
    public Collection $wines;                           // in the order of wine_ids

    /** Constraints for the relation queries, keyed by property. */
    public static function eagerLoad(): array
    {
        return ['wines' => fn (Builder $query) => $query->where('is_published', true)];
    }
}
```

Type the property as the model (nullable) for a single key, or as a `Collection` for a list of keys. Declare it as a plain property, outside the constructor. The key must be a property of the block that is not `#[Translatable]`, and `#[FromRelation]` works only on the block class, not in a nested `Data`. Keys with no matching model, and models filtered out by `eagerLoad()`, are skipped.

Load the relations when you query the blocks, or later on blocks you already have:

```php
Page::with(['blocks' => fn ($query) => $query->withTranslations('en')->withBlockRelations()])->find($id);

$page->blocks->loadBlockRelations();
$block->loadBlockRelations();
```

A page with three wine lists and two wine selections runs one query for the categories (plus one for their wines) and one for the selected wines. Blocks without relations add no query.

Relation properties are left out of validation, `toArray()`, `toJson()` and the stored JSON. Reading one that was not loaded throws `BlockRelationNotLoaded` everywhere but production, where it reads as `null` or an empty collection (`blocks.relations.throw_when_not_loaded`). Changing the key drops the loaded model: load the relations again.

Keys are stored in the block JSON, so there is no foreign key: deleting a model leaves its key in the blocks, where it is skipped on read. To find those blocks:

```bash
php artisan blocks:check-relations                    # every block type with relations
php artisan blocks:check-relations --type=wine_list   # only some types
```

Blocks in the trash are not checked. The command lists each block with its owner, the property and the missing keys, and exits with an error when it finds any, so it can run in a scheduled task or in CI. Models hidden by a global scope (e.g. soft deleted) count as missing; the constraints in `eagerLoad()` do not.

## Schema Versions

**Adding a field** needs no version when the field is nullable or has a default. Without either, the blocks already stored cannot be built, and reading their `data` throws `CannotCreateData`.

When a block's fields change shape (a field is renamed, moved or split), raise `version()` and turn the old shapes into the new one in `migrate()`. No database migration is needed:

```php
#[Block('quote')]
class QuoteBlock extends TranslatableBlockData
{
    public function __construct(
        #[Translatable]
        public string $text,           // was `quote` in version 1
        public ?string $author_name,   // was `author` in version 1
    ) {}

    public static function version(): int
    {
        return 2;
    }

    public static function migrate(array $payload, int $fromVersion): array
    {
        if ($fromVersion < 2) {
            if (array_key_exists('quote', $payload)) {
                $payload['text'] = $payload['quote'];
            }

            if (array_key_exists('author', $payload)) {
                $payload['author_name'] = $payload['author'];
            }

            unset($payload['quote'], $payload['author']);
        }

        return $payload;
    }
}
```

Each block stores the version its data was written with in `data_version`. Blocks with an older version are migrated when read, so pages keep working right after a deploy. The next save writes them in the current shape: the shared data and every stored locale. To rewrite all of them at once:

```bash
php artisan blocks:upgrade                 # every outdated block
php artisan blocks:upgrade --type=quote    # only some types
```

Blocks that fail validation after the migration are listed, left unchanged, and make the command exit with an error. Blocks in the trash are skipped, and are migrated when read after a restore: keep the old steps of `migrate()` as long as there can be any.

`migrate()` receives the stored payload. For a translatable block that is the shared fields plus the fields of one locale, and some translated fields may be missing (they fall back to another locale), so check keys before moving them. Handle every older version in the same method (`if ($fromVersion < 2) …`, `if ($fromVersion < 3) …`).

## Validation

Blocks are validated with their laravel-data rules before they reach the database (`blocks.validate_on_save`, on by default):

- an array assigned to `data` goes through `validateAndCreate()`, so a missing or invalid field throws a `ValidationException` right away;
- on save, the complete block is validated: the shared fields with the block locale when `data` changed, and with every locale that has unsaved translations (each merged with the fallback locale). A failure throws before anything is written.

Saving a block whose data and translations did not change validates nothing and runs no extra query.

```php
$block->putTranslation('en', ['title' => str_repeat('a', 300)]);
$block->save(); // ValidationException: title must not be greater than 255 characters
```

You can still validate input yourself, for example in a form request: `HeroBlock::validateAndCreate($request->input('data'))`.

## Registry and Facade

The `Blocks` facade wraps the registry built from `blocks.blocks` and the discovered classes:

```php
use BrunosCode\Blocks\Facades\Blocks;

Blocks::register(GalleryBlock::class);   // register at runtime
Blocks::all();                           // ['hero' => HeroBlock::class, …]
Blocks::classFor('hero');                // HeroBlock::class, or null
Blocks::keyFor(HeroBlock::class);        // 'hero'
Blocks::metadataFor(HeroBlock::class);   // the #[Block] attribute instance
```

Registering a class that does not extend `BlockData`, has no `#[Block]` attribute, or reuses a key throws `InvalidBlockData`.

## Unknown Block Types

If a record has a `type` with no registered class (an old record, a removed class), `data` returns an `UnknownBlock` that keeps the raw payload, and a warning is logged. Pages keep rendering, nothing is lost, and saving the model writes the payload back unchanged.

```php
$block->data;          // UnknownBlock
$block->data->type;    // 'old_banner'
$block->data->payload; // the raw array
```

## Configuration

```php
return [
    // Block model used by HasBlocks; must extend BrunosCode\Blocks\Models\Block.
    'model' => BrunosCode\Blocks\Models\Block::class,

    // Block classes to register by hand.
    'blocks' => [],

    // Directories scanned for block classes, as namespace => directory.
    'discover' => ['App\\Blocks' => app_path('Blocks')],

    // Validate block data with its laravel-data rules before saving.
    'validate_on_save' => true,

    // Throw when a #[FromRelation] property is read but not loaded; null = outside production.
    'relations' => [
        'throw_when_not_loaded' => null,
    ],

    // Set to true by `blocks:install-translations`.
    'translations' => [
        'enabled' => false,
    ],

    // Locales accepted by putTranslation(); null = app locale + fallback locale.
    'locales' => null,

    // Locale used when a translated field is missing; null = app.fallback_locale.
    'fallback_locale' => null,
];
```

## Roadmap

| Package | What it does | Status |
|---|---|---|
| `brunoscode/laravel-blocks` (this one) | The core | Released, `0.x` |
| `brunoscode/filament-blocks` | Filament forms generated from the block classes, and a builder field | Released, `0.x` |
| `brunoscode/filament-live-preview` | A live preview window for any Filament form; does not depend on the other two | Released, `0.x` |

## Laravel Boost

The package ships a [Laravel Boost](https://github.com/laravel/boost) skill, `laravel-blocks-development`. Run `php artisan boost:install` in your app and select this package to add it.

## Testing

```bash
composer test     # Pest
composer analyse  # Larastan, level 5
composer format   # Pint
```

CI runs the suite on PHP 8.3 / 8.4 / 8.5 × Laravel 12 / 13 × lowest and stable dependencies.

## Changelog

Please see [CHANGELOG.md](CHANGELOG.md) for what has changed recently.

## Credits

- [BrunosCode](https://github.com/BrunosCode)
- [All Contributors](https://github.com/BrunosCode/laravel-blocks/graphs/contributors)

## Contributing

Contributions are welcome! Please submit a pull request or open an issue to discuss what you would like to change.

## License

The MIT License (MIT). Please see [License File](LICENSE.md) for more information.
