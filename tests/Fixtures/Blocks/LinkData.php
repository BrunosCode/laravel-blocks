<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Data;

class LinkData extends Data
{
    public function __construct(
        #[MapInputName('href')]
        public string $url,
    ) {}
}
