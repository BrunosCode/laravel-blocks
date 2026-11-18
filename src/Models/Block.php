<?php

namespace BrunosCode\Blocks\Models;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Casts\BlockDataCast;
use BrunosCode\Blocks\UnknownBlock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $type
 * @property BlockData|UnknownBlock|null $data
 * @property int $sort_order
 */
class Block extends Model
{
    protected $table = 'blocks';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => BlockDataCast::class,
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function blockable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeOfType(Builder $query, string ...$types): void
    {
        $query->whereIn('type', $types);
    }
}
