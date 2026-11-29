<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\FromRelation;
use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Tests\Fixtures\Models\Category;

#[Block('category')]
class CategoryBlock extends BlockData
{
    public ?int $category_id = null;

    #[FromRelation(Category::class, key: 'category_id', with: ['products'])]
    public ?Category $category = null;
}
