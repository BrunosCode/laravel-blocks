<?php

namespace Workbench\App\Models;

use BrunosCode\Blocks\Concerns\HasBlocks;
use Illuminate\Database\Eloquent\Model;

/**
 * A page that owns blocks, used by the tests and by static analysis of HasBlocks.
 */
class Page extends Model
{
    use HasBlocks;

    protected $table = 'pages';

    protected $guarded = ['id'];
}
