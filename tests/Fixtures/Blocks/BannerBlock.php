<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;

/**
 * Version 1 stored the link as `url`.
 */
#[Block('banner')]
class BannerBlock extends BlockData
{
    public function __construct(
        public string $link,
    ) {}

    public static function version(): int
    {
        return 2;
    }

    public static function migrate(array $payload, int $fromVersion): array
    {
        if ($fromVersion < 2) {
            $payload['link'] = $payload['url'] ?? '';
            unset($payload['url']);
        }

        return $payload;
    }
}
