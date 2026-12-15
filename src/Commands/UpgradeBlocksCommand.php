<?php

namespace BrunosCode\Blocks\Commands;

use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Support\BlockModel;
use BrunosCode\Blocks\Support\BlockRegistry;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Rewrites the blocks stored with an older version() of their class in the
 * current shape, so they no longer need migrating on every read.
 */
class UpgradeBlocksCommand extends Command
{
    protected $signature = 'blocks:upgrade {--type=* : Upgrade only these block types}';

    protected $description = 'Rewrite blocks stored with an older schema version';

    public function handle(BlockRegistry $registry): int
    {
        $types = (array) $this->option('type');
        $upgraded = 0;
        $failed = 0;

        foreach ($registry->all() as $key => $class) {
            if ($types !== [] && ! in_array($key, $types, true)) {
                continue;
            }

            BlockModel::className()::query()
                ->where('type', $key)
                ->where('data_version', '<', $class::version())
                ->chunkById(100, function (Collection $blocks) use (&$upgraded, &$failed): void {
                    foreach ($blocks as $block) {
                        if (! $block instanceof Block) {
                            continue;
                        }

                        try {
                            $block->save();
                            $upgraded++;
                        } catch (ValidationException $exception) {
                            $failed++;
                            $this->components->error("Block [{$block->getKey()}] ({$block->blockType()}): {$exception->getMessage()}");
                        }
                    }
                });
        }

        $this->components->info("Upgraded {$upgraded} ".str('block')->plural($upgraded).'.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
