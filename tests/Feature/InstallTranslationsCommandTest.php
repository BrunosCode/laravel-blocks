<?php

use Illuminate\Support\Facades\File;

function publishedTranslationMigrations(): array
{
    return File::glob(database_path('migrations/*_create_block_translations_table.php'));
}

beforeEach(function () {
    File::delete([config_path('blocks.php'), ...publishedTranslationMigrations()]);
});

afterEach(function () {
    File::delete([config_path('blocks.php'), ...publishedTranslationMigrations()]);
});

it('publishes the translations migration and enables translations in the config', function () {
    $this->artisan('blocks:install-translations')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(publishedTranslationMigrations())->toHaveCount(1)
        ->and(File::get(config_path('blocks.php')))->toMatch("/'translations'\s*=>\s*\[[^\]]*'enabled'\s*=>\s*true/");
});

it('does not publish the migration twice', function () {
    $this->artisan('blocks:install-translations')->expectsConfirmation('Run the migrations now?', 'no');
    $this->artisan('blocks:install-translations')
        ->expectsOutputToContain('already published')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(publishedTranslationMigrations())->toHaveCount(1);
});

it('leaves the translations migration out of the default publish', function () {
    $this->artisan('vendor:publish', ['--tag' => 'blocks-migrations'])->assertSuccessful();

    $published = File::glob(database_path('migrations/*_create_blocks_table.php'));
    File::delete($published);

    expect($published)->toHaveCount(1)
        ->and(publishedTranslationMigrations())->toBe([]);
});
