<?php

use BrunosCode\Blocks\Tests\Fixtures\Models\BlockKind;
use BrunosCode\Blocks\Tests\Fixtures\Models\Category;
use BrunosCode\Blocks\Tests\Fixtures\Models\EnumTypedBlock;
use Illuminate\Support\Facades\DB;
use Workbench\App\Models\Page;

beforeEach(function () {
    config()->set('blocks.model', EnumTypedBlock::class);
    $this->page = Page::create(['title' => 'Home']);
});

it('reads and writes translations when the type is cast to an enum', function () {
    $block = $this->page->blocks()->create(['type' => BlockKind::Hero, 'data' => ['title' => 'Benvenuti']]);
    $block->putTranslation('en', ['title' => 'Welcome'])->save();

    expect($block->fresh()->type)->toBe(BlockKind::Hero)
        ->and($block->fresh()->dataFor('en')->title)->toBe('Welcome');
});

it('loads relations and upgrades data when the type is cast to an enum', function () {
    $category = Category::create(['name' => 'Rossi']);
    $this->page->blocks()->create(['type' => BlockKind::Category, 'data' => ['category_id' => $category->id]]);
    $banner = $this->page->blocks()->create(['type' => BlockKind::Banner, 'data' => ['link' => '/vini']]);
    DB::table('blocks')->where('id', $banner->id)->update(['data' => json_encode(['url' => '/vini']), 'data_version' => 1]);

    $blocks = $this->page->blocks()->withBlockRelations()->get();
    $blocks[1]->save();

    expect($blocks[0]->data->category->name)->toBe('Rossi')
        ->and($blocks[1]->fresh()->data_version)->toBe(2);
});
