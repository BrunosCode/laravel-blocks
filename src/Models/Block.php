<?php

namespace BrunosCode\Blocks\Models;

use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Casts\BlockDataCast;
use BrunosCode\Blocks\Models\Concerns\HasBlockRelations;
use BrunosCode\Blocks\Models\Concerns\HasBlockTranslations;
use BrunosCode\Blocks\Models\Concerns\SortsBlocks;
use BrunosCode\Blocks\Models\Concerns\VersionsBlockData;
use BrunosCode\Blocks\UnknownBlock;
use Illuminate\Database\Eloquent\Attributes\CollectedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $type
 * @property BlockData|UnknownBlock|null $data
 * @property int $data_version
 * @property int $sort_order
 * @property-read Collection<int, BlockTranslation> $blockTranslations
 */
#[CollectedBy(BlockCollection::class)]
class Block extends Model
{
    use HasBlockRelations;
    use HasBlockTranslations;
    use SortsBlocks;
    use VersionsBlockData;

    protected $table = 'blocks';

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => BlockDataCast::class,
            'data_version' => 'integer',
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
     * The stored type key, also when the app casts `type` to an enum.
     */
    public function blockType(): ?string
    {
        $type = $this->attributes['type'] ?? null;

        return $type === null ? null : (string) $type;
    }

    /**
     * @param  Builder<static>  $query
     */
    public function scopeOfType(Builder $query, string ...$types): void
    {
        $query->whereIn('type', $types);
    }
}
