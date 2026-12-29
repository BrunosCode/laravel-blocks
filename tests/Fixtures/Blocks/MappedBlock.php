<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\TranslatableBlockData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\MapOutputName;

/**
 * Required fields that are given with a name and stored with another.
 */
#[Block('mapped')]
class MappedBlock extends TranslatableBlockData
{
    /**
     * @param  array<int, LinkData>  $links
     */
    public function __construct(
        #[Translatable, MapInputName('heading')]
        public string $title,
        #[MapInputName('icon')]
        public string $iconName,
        #[MapInputName('tone'), MapOutputName('colour')]
        public string $color,
        public LinkData $main,
        #[DataCollectionOf(LinkData::class)]
        public array $links,
    ) {}
}
