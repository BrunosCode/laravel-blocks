<?php

namespace BrunosCode\Blocks\Support;

use BrunosCode\Blocks\Attributes\Block;
use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use BrunosCode\Blocks\TranslatableBlockData;
use ReflectionClass;

/**
 * Maps block keys (the `type` column) to their BlockData classes.
 */
final class BlockRegistry
{
    /** @var array<string, class-string<BlockData>> */
    private array $classesByKey = [];

    /** @var array<class-string<BlockData>, Block> */
    private array $metadataByClass = [];

    /**
     * @param  class-string<BlockData>  ...$classes
     */
    public function register(string ...$classes): self
    {
        foreach ($classes as $class) {
            $metadata = $this->readMetadata($class);
            $existing = $this->classesByKey[$metadata->key] ?? null;

            if ($existing !== null && $existing !== $class) {
                throw InvalidBlockData::duplicateKey($metadata->key, $existing, $class);
            }

            $this->classesByKey[$metadata->key] = $class;
            $this->metadataByClass[$class] = $metadata;
        }

        return $this;
    }

    /**
     * @return array<string, class-string<BlockData>>
     */
    public function all(): array
    {
        return $this->classesByKey;
    }

    /**
     * @return class-string<BlockData>|null
     */
    public function classFor(?string $key): ?string
    {
        return $key === null ? null : ($this->classesByKey[$key] ?? null);
    }

    /**
     * @param  class-string<BlockData>  $class
     */
    public function keyFor(string $class): string
    {
        return $this->metadataFor($class)->key;
    }

    /**
     * @param  class-string<BlockData>  $class
     */
    public function metadataFor(string $class): Block
    {
        return $this->metadataByClass[$class] ?? throw InvalidBlockData::unregisteredClass($class);
    }

    /**
     * @param  class-string  $class
     */
    private function readMetadata(string $class): Block
    {
        if (! is_subclass_of($class, BlockData::class)) {
            throw InvalidBlockData::notBlockData($class);
        }

        if (is_subclass_of($class, TranslatableBlockData::class) && ! config('blocks.translations.enabled')) {
            throw InvalidBlockData::translationsDisabled($class);
        }

        $attribute = (new ReflectionClass($class))->getAttributes(Block::class)[0] ?? null;

        if ($attribute === null) {
            throw InvalidBlockData::missingAttribute($class);
        }

        return $attribute->newInstance();
    }
}
