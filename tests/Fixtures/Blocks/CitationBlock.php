<?php

namespace BrunosCode\Blocks\Tests\Fixtures\Blocks;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\TranslatableBlockData;

/**
 * Version 1 stored `quote` (translated) and `author`.
 */
#[Block('citation')]
class CitationBlock extends TranslatableBlockData
{
    public function __construct(
        #[Translatable]
        public string $text,
        public ?string $author_name = null,
    ) {}

    public static function version(): int
    {
        return 2;
    }

    public static function migrate(array $payload, int $fromVersion): array
    {
        if ($fromVersion < 2) {
            if (array_key_exists('quote', $payload)) {
                $payload['text'] = $payload['quote'];
            }

            if (array_key_exists('author', $payload)) {
                $payload['author_name'] = $payload['author'];
            }

            unset($payload['quote'], $payload['author']);
        }

        return $payload;
    }
}
