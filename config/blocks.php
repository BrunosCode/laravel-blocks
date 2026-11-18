<?php

return [

    /*
     * The Eloquent model used for blocks. Extend BrunosCode\Blocks\Models\Block
     * in your app to add relations (media, categories, …) and point this to it.
     */
    'model' => BrunosCode\Blocks\Models\Block::class,

    /*
     * Block classes to register. Each class must extend BlockData and carry
     * the #[Block] attribute with its unique key.
     */
    'blocks' => [
        // App\Blocks\HeroBlock::class,
    ],

    /*
     * Locales accepted by #[Translatable] fields. When null, the app locale
     * and the app fallback locale are used.
     */
    'locales' => null,

    /*
     * Locale that must be present when a required translatable field is given
     * as an array. When null, config('app.fallback_locale') is used.
     */
    'fallback_locale' => null,

];
