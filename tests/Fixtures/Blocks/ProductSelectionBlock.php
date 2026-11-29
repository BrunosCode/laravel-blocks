<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\FromRelation;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\Tests\Fixtures\Models\Product;
use BrunosCode\Blocks\TranslatableBlockData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

#[Block('product_selection')]
class ProductSelectionBlock extends TranslatableBlockData
{
    #[Translatable]
    public ?string $title = null;

    /** @var list<int> */
    public array $product_ids = [];

    /** @var Collection<int, Product> */
    #[FromRelation(Product::class, key: 'product_ids')]
    public Collection $products;

    public static function eagerLoad(): array
    {
        return [
            'products' => fn (Builder $query) => $query->where('is_published', true),
        ];
    }
}
