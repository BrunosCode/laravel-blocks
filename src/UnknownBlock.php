<?php

namespace BrunosCode\Blocks;

use Illuminate\Contracts\Support\Arrayable;
use JsonSerializable;

/**
 * Stands in for a block whose type has no registered class (an old record, a
 * removed class). It keeps the raw payload so nothing breaks and nothing is lost.
 *
 * @implements Arrayable<string, mixed>
 */
final class UnknownBlock implements Arrayable, JsonSerializable
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        public readonly ?string $type,
        public readonly array $payload,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->payload;
    }
}
