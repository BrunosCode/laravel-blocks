<?php

use BrunosCode\Blocks\Attributes\Block as BlockAttribute;
use BrunosCode\Blocks\Attributes\FromRelation;
use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Exceptions\BlockRelationNotLoaded;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\Models\Block;
use BrunosCode\Blocks\Support\BlockRelations;
use BrunosCode\Blocks\Tests\Fixtures\Models\Category;
use BrunosCode\Blocks\Tests\Fixtures\Models\Product;
use Illuminate\Support\Facades\DB;
use Workbench\App\Models\Page;

beforeEach(function () {
    $this->page = Page::create(['title' => 'Home']);
    $this->reds = Category::create(['name' => 'Rossi']);
    $this->whites = Category::create(['name' => 'Bianchi']);
    $this->barolo = Product::create(['name' => 'Barolo', 'category_id' => $this->reds->id]);
    $this->arneis = Product::create(['name' => 'Arneis', 'category_id' => $this->whites->id]);
    $this->draft = Product::create(['name' => 'Bozza', 'category_id' => $this->whites->id, 'is_published' => false]);
});

it('loads every relation of the blocks with one query per relation', function () {
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->whites->id]]);
    $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->arneis->id, $this->barolo->id]]]);
    $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->barolo->id]]]);
    $this->page->blocks()->create(['type' => 'spacer', 'data' => []]);

    DB::enableQueryLog();
    $blocks = $this->page->blocks()->withBlockRelations()->get();

    // blocks, categories, their products, the selected products
    expect(DB::getQueryLog())->toHaveCount(4)
        ->and($blocks[0]->data->category->name)->toBe('Rossi')
        ->and($blocks[0]->data->category->products->pluck('name')->all())->toBe(['Barolo'])
        ->and($blocks[1]->data->category->name)->toBe('Bianchi')
        ->and($blocks[2]->data->products->pluck('name')->all())->toBe(['Arneis', 'Barolo'])
        ->and($blocks[3]->data->products->pluck('name')->all())->toBe(['Barolo']);
});

it('loads the relations of eager loaded blocks', function () {
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);

    $page = Page::with(['blocks' => fn ($query) => $query->withBlockRelations()])->find($this->page->id);

    expect($page->blocks->first()->data->category->name)->toBe('Rossi');
});

it('loads the relations of blocks already queried', function () {
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);
    $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->arneis->id]]]);

    $blocks = $this->page->blocks->loadBlockRelations();
    $single = Block::query()->ofType('category')->first()->loadBlockRelations();

    expect($blocks[0]->data->category->name)->toBe('Rossi')
        ->and($blocks[1]->data->products->pluck('name')->all())->toBe(['Arneis'])
        ->and($single->data->category->name)->toBe('Rossi');
});

it('skips missing keys and models filtered out by eagerLoad()', function () {
    $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->draft->id, 999, $this->arneis->id]]]);
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => 999]]);
    $this->page->blocks()->create(['type' => 'category', 'data' => []]);

    $blocks = $this->page->blocks()->withBlockRelations()->get();

    expect($blocks[0]->data->products->pluck('name')->all())->toBe(['Arneis'])
        ->and($blocks[1]->data->category)->toBeNull()
        ->and($blocks[2]->data->category)->toBeNull();
});

it('throws when a relation was not loaded', function () {
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);

    $this->page->blocks()->first()->data->category;
})->throws(BlockRelationNotLoaded::class, 'CategoryBlock::$category] is not loaded');

it('reads a relation that was not loaded as empty when throwing is off', function () {
    config()->set('blocks.relations.throw_when_not_loaded', false);
    $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);
    $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['product_ids' => [$this->arneis->id]]]);

    $blocks = $this->page->blocks;

    expect($blocks[0]->data->category)->toBeNull()
        ->and($blocks[1]->data->products)->toBeEmpty();
});

it('never stores the relations', function () {
    $block = $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);
    $block->loadBlockRelations();

    $block->data->category_id = $this->whites->id;
    $block->save();

    expect(json_decode($block->getRawOriginal('data'), true))->toBe(['category_id' => $this->whites->id])
        ->and($block->data->toArray())->toBe(['category_id' => $this->whites->id]);
});

it('drops a loaded relation when its key changes', function () {
    $block = $this->page->blocks()->create(['type' => 'category', 'data' => ['category_id' => $this->reds->id]]);
    $block->loadBlockRelations();

    $block->data = ['category_id' => $this->whites->id];

    $block->data->category;
})->throws(BlockRelationNotLoaded::class);

it('keeps the relations when the blocks are read in another locale', function () {
    $block = $this->page->blocks()->create(['type' => 'product_selection', 'data' => ['title' => 'Selezione', 'product_ids' => [$this->barolo->id]]]);
    $block->putTranslation('en', ['title' => 'Selection'])->save();

    $first = $this->page->blocks()->withBlockRelations()->withTranslations('en')->first();
    $second = $this->page->blocks()->withTranslations('en')->withBlockRelations()->first();

    foreach ([$first, $second] as $loaded) {
        expect($loaded->data->title)->toBe('Selection')
            ->and($loaded->data->products->pluck('name')->all())->toBe(['Barolo'])
            ->and($loaded->dataFor('it')->products->pluck('name')->all())->toBe(['Barolo']);
    }
});

it('refuses a relation whose key is not a stored property', function () {
    $class = new #[BlockAttribute('broken')] class extends BlockData
    {
        #[FromRelation(Category::class, key: 'missing_id')]
        public ?Category $category = null;
    };

    BlockRelations::for($class::class);
})->throws(InvalidBlockData::class, 'its key [missing_id] must be a stored, not translatable property');
