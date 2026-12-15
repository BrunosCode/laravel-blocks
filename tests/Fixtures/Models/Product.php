<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_published' => 'boolean'];
}
