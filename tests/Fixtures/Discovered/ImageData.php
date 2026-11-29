<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Discovered;

use Spatie\LaravelData\Data;

class ImageData extends Data
{
    public function __construct(
        public string $url = '',
    ) {}
}
