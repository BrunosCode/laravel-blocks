<?php

namespace BrunosCode\Blocks\Commands;

use BrunosCode\Blocks\Support\BlockDiscovery;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Writes the discovered block classes to bootstrap/cache/blocks.php, so that
 * production does not scan the block directories on every request.
 * Runs with `php artisan optimize`.
 */
class CacheBlocksCommand extends Command
{
    protected $signature = 'blocks:cache';

    protected $description = 'Cache the discovered block classes';

    public function handle(Filesystem $files): int
    {
        $files->delete(BlockDiscovery::cachePath());
        $classes = BlockDiscovery::discover();

        $files->ensureDirectoryExists(dirname(BlockDiscovery::cachePath()));
        $lines = array_map(fn (string $class): string => '    \\'.ltrim($class, '\\').'::class,'.PHP_EOL, $classes);
        $files->put(BlockDiscovery::cachePath(), '<?php'.PHP_EOL.PHP_EOL.'return ['.PHP_EOL.implode('', $lines).'];'.PHP_EOL);

        $this->components->info('Cached '.count($classes).' block '.str('class')->plural(count($classes)).'.');

        return self::SUCCESS;
    }
}
