<?php

use Illuminate\Support\Facades\File;

beforeEach(fn () => File::deleteDirectory(app_path('Blocks')));
afterEach(fn () => File::deleteDirectory(app_path('Blocks')));

it('creates a block class with a key derived from the name', function () {
    $this->artisan('make:block', ['name' => 'CtaBanner'])->assertSuccessful();

    $contents = File::get(app_path('Blocks/CtaBannerBlock.php'));

    expect($contents)
        ->toContain('namespace App\Blocks;')
        ->toContain("#[Block('cta_banner', label: 'Cta Banner')]")
        ->toContain('final class CtaBannerBlock extends BlockData');
});

it('does not add the Block suffix twice', function () {
    $this->artisan('make:block', ['name' => 'HeroBlock'])->assertSuccessful();

    expect(File::exists(app_path('Blocks/HeroBlock.php')))->toBeTrue()
        ->and(File::get(app_path('Blocks/HeroBlock.php')))->toContain("#[Block('hero', label: 'Hero')]");
});

it('creates a translatable block', function () {
    $this->artisan('make:block', ['name' => 'Hero', '--translatable' => true])->assertSuccessful();

    expect(File::get(app_path('Blocks/HeroBlock.php')))
        ->toContain('final class HeroBlock extends TranslatableBlockData')
        ->toContain('#[Translatable]');
});
