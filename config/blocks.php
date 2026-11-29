<?php

return [

    /*
     * The Eloquent model used for blocks, e.g. by the HasBlocks trait. Extend
     * BrunosCode\Blocks\Models\Block in your app to add relations (media,
     * categories, …) and point this to it.
     */
    'model' => BrunosCode\Blocks\Models\Block::class,

    /*
     * Block classes to register by hand. Each class must extend BlockData and
     * carry the #[Block] attribute with its unique key.
     */
    'blocks' => [
        // App\Blocks\HeroBlock::class,
    ],

    /*
     * Directories scanned for block classes, as namespace => directory.
     * Non-abstract BlockData classes with a #[Block] attribute are registered.
     * Cache the result in production with `php artisan blocks:cache` (also
     * run by `php artisan optimize`).
     */
    'discover' => [
        'App\\Blocks' => app_path('Blocks'),
    ],

    /*
     * Validate block data with its laravel-data rules before saving: arrays
     * assigned to `data` go through validateAndCreate(), and the complete
     * block (shared fields plus each changed locale) is validated on save.
     */
    'validate_on_save' => true,

    'relations' => [

        /*
         * Throw when a #[FromRelation] property is read but was not loaded
         * with withBlockRelations() or loadBlockRelations(), to catch N+1
         * queries early. When null: everywhere but production, where the
         * property reads as null or as an empty collection.
         */
        'throw_when_not_loaded' => null,

    ],

    'translations' => [

        /*
         * Turned on by `php artisan blocks:install-translations`, which also
         * publishes the block_translations migration. Block classes that
         * extend TranslatableBlockData can be registered only when true.
         */
        'enabled' => false,

    ],

    /*
     * Locales accepted by #[Translatable] fields. When null, the app locale
     * and the app fallback locale are used.
     */
    'locales' => null,

    /*
     * Locale used for a translatable field that has no value in the requested
     * locale. When null, config('app.fallback_locale') is used.
     */
    'fallback_locale' => null,

];
