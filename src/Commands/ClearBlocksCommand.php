<?php

namespace BrunosCode\Blocks\Commands;

use BrunosCode\Blocks\Support\BlockDiscovery;
use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Removes the block class cache. Runs with `php artisan optimize:clear`.
 */
class ClearBlocksCommand extends Command
{
    protected $signature = 'blocks:clear';

    protected $description = 'Remove the block class cache';

    public function handle(Filesystem $files): int
    {
        $files->delete(BlockDiscovery::cachePath());

        $this->components->info('Block class cache cleared.');

        return self::SUCCESS;
    }
}
