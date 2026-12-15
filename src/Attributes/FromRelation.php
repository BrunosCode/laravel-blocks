<?php

namespace BrunosCode\Blocks\Attributes;

use Attribute;
use Illuminate\Database\Eloquent\Model;
use Spatie\LaravelData\Attributes\Computed;

/**
 * Fills a property with the models whose keys are stored in another field of
 * the block. The property is never stored nor validated: it is filled by
 * withBlockRelations() / loadBlockRelations(), one query per relation for all
 * the loaded blocks.
 *
 * Type the property as the model (nullable) for a single key, or as a
 * Collection for a list of keys: the models keep the order of the keys.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class FromRelation extends Computed
{
    /**
     * @param  class-string<Model>  $model
     * @param  string  $key  The property holding the key or the list of keys.
     * @param  list<string>  $with  Relations to eager load on the models.
     */
    public function __construct(
        public readonly string $model,
        public readonly string $key,
        public readonly array $with = [],
    ) {}
}
