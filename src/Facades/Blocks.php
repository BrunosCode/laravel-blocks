<?php

namespace BrunosCode\Blocks\Facades;

use BrunosCode\Blocks\Support\BlockRegistry;
use Illuminate\Support\Facades\Facade;

/**
 * @method static BlockRegistry register(string ...$classes)
 * @method static array<string, class-string<\BrunosCode\Blocks\BlockData>> all()
 * @method static class-string<\BrunosCode\Blocks\BlockData>|null classFor(?string $key)
 * @method static string keyFor(string $class)
 * @method static \BrunosCode\Blocks\Attributes\Block metadataFor(string $class)
 *
 * @see BlockRegistry
 */
class Blocks extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return BlockRegistry::class;
    }
}
