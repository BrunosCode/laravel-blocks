<?php

namespace BrunosCode\Blocks\Models;

use BrunosCode\Blocks\Support\BlockModel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The translated fields of one block in one locale.
 *
 * @property int $id
 * @property int $block_id
 * @property string $locale
 * @property array<string, mixed> $data
 */
class BlockTranslation extends Model
{
    protected $table = 'block_translations';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Block, $this>
     */
    public function block(): BelongsTo
    {
        return $this->belongsTo(BlockModel::className());
    }
}
