<?php

use BrunosCode\Blocks\Tests\Fixtures\Models\Category;
use BrunosCode\Blocks\Tests\Fixtures\Models\Product;
use Workbench\App\Models\Page;

beforeEach(function () {
    $this->page = Page::create(['title' => 'Home']);
    $this->category = Category::create(['name' => 'Rossi']);
    $this->barolo = Product::create(['name' => 'Barolo']);
    $this->draft = Product::create(['name' => 'Bozza', 'is_published' => false]);
});

it('passes when every key points to an existing model', function () {
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->category->id]]);
    // Unpublished products are filtered by eagerLoad(), but they still exist.
    $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->barolo->id, $this->draft->id]]]);

    $this->artisan('blocks:check-relations')
        ->expectsOutputToContain('Every block relation points to an existing model.')
        ->assertSuccessful();
});

it('lists each block that references deleted models', function () {
    $selection = $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->barolo->id, 41, 42]]]);
    $category = $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => 99]]);
    $this->page->blocks()->create(['type' => 'category', 'data' => []]);

    $this->artisan('blocks:check-relations')
        ->expectsTable(['Block', 'Type', 'Owner', 'Property', 'Missing keys'], [
            [(string) $selection->id, 'product_selection', $this->page->getMorphClass().' #'.$this->page->id, 'products', '41, 42'],
            [(string) $category->id, 'category', $this->page->getMorphClass().' #'.$this->page->id, 'category', '99'],
        ])
        ->expectsOutputToContain('2 blocks reference missing models.')
        ->assertFailed();
});

it('checks only the requested types', function () {
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => 99]]);

    $this->artisan('blocks:check-relations', ['--type' => ['product_selection']])->assertSuccessful();
});
