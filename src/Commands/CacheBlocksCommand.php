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
        $files->put(BlockDiscovery::cachePath(), '<?php return '.var_export($classes, true).';'.PHP_EOL);

        $this->components->info('Cached '.count($classes).' block '.str('class')->plural(count($classes)).'.');

        return self::SUCCESS;
    }
}
