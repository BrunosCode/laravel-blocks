<?php

namespace BrunosCode\Blocks\Support;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;
use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;

/**
 * Finds block classes in the directories listed in config('blocks.discover')
 * (namespace => directory), or reads them from the cache written by
 * `php artisan blocks:cache`.
 */
final class BlockDiscovery
{
    public static function cachePath(): string
    {
        return app()->bootstrapPath('cache/blocks.php');
    }

    /**
     * @return list<class-string<BlockData>>
     */
    public static function classes(): array
    {
        if (is_file(self::cachePath())) {
            return require self::cachePath();
        }

        return self::discover();
    }

    /**
     * @return list<class-string<BlockData>>
     */
    public static function discover(): array
    {
        $classes = [];

        foreach ((array) config('blocks.discover', []) as $namespace => $directory) {
            foreach (self::classesIn((string) $namespace, (string) $directory) as $class) {
                $classes[] = $class;
            }
        }

        sort($classes);

        return array_values(array_unique($classes));
    }

    /**
     * @return list<class-string<BlockData>>
     */
    private static function classesIn(string $namespace, string $directory): array
    {
        if (! is_dir($directory)) {
            return [];
        }

        $directory = rtrim((string) realpath($directory), DIRECTORY_SEPARATOR);
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
        $classes = [];

        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php') {
                continue;
            }

            $relative = substr($file->getRealPath(), strlen($directory) + 1, -4);
            $class = trim($namespace, '\\').'\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);

            if (self::isBlockClass($class)) {
                $classes[] = $class;
            }
        }

        return $classes;
    }

    /**
     * @phpstan-assert-if-true class-string<BlockData> $class
     */
    private static function isBlockClass(string $class): bool
    {
        if (! class_exists($class) || ! is_subclass_of($class, BlockData::class)) {
            return false;
        }

        $reflection = new ReflectionClass($class);

        return ! $reflection->isAbstract() && $reflection->getAttributes(Block::class) !== [];
    }
}
