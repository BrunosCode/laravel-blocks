<?php

namespace BrunosCode\Blocks\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;

/**
 * Opt-in install of block translations: publishes the block_translations
 * migration and turns `blocks.translations.enabled` on in the app config.
 * Kept apart from `blocks:install`, so single-language apps never get the table.
 */
class InstallTranslationsCommand extends Command
{
    protected $signature = 'blocks:install-translations';

    protected $description = 'Publish the block_translations migration and enable block translations';

    private const MIGRATION_NAME = 'create_block_translations_table';

    public function handle(Filesystem $files): int
    {
        $this->publishMigration($files);
        $this->enableInConfig($files);

        if ($this->confirm('Run the migrations now?')) {
            $this->call('migrate');
        }

        return self::SUCCESS;
    }

    private function publishMigration(Filesystem $files): void
    {
        $existing = $files->glob(database_path('migrations/*_'.self::MIGRATION_NAME.'.php'));

        if ($existing !== []) {
            $this->components->info('The block_translations migration is already published.');

            return;
        }

        $target = database_path('migrations/'.date('Y_m_d_His').'_'.self::MIGRATION_NAME.'.php');
        $files->ensureDirectoryExists(dirname($target));
        $files->copy(__DIR__.'/../../database/migrations/'.self::MIGRATION_NAME.'.php.stub', $target);

        $this->components->info('Published migration ['.basename($target).'].');
    }

    private function enableInConfig(Filesystem $files): void
    {
        $path = config_path('blocks.php');

        if (! $files->exists($path)) {
            $this->callSilently('vendor:publish', ['--tag' => 'blocks-config']);
        }

        $contents = $files->get($path);
        $enabled = preg_replace(
            "/('translations'\s*=>\s*\[[^\]]*?'enabled'\s*=>\s*)false/s",
            '${1}true',
            $contents,
            1,
            $count,
        );

        if ($count === 1) {
            $files->put($path, (string) $enabled);
            $this->components->info('Enabled block translations in [config/blocks.php].');

            return;
        }

        if (preg_match("/'translations'\s*=>\s*\[[^\]]*?'enabled'\s*=>\s*true/s", $contents) === 1) {
            $this->components->info('Block translations are already enabled in [config/blocks.php].');

            return;
        }

        $this->components->warn("Could not find 'translations.enabled' in [config/blocks.php]: set it to true by hand.");
    }
}
