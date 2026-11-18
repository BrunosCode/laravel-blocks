<?php

namespace BrunosCode\Blocks\Exceptions;

use InvalidArgumentException;

final class InvalidBlockData extends InvalidArgumentException
{
    public static function missingAttribute(string $class): self
    {
        return new self("Block class [{$class}] must carry the #[Block] attribute with its key.");
    }

    public static function notBlockData(string $class): self
    {
        return new self("Block class [{$class}] must extend BrunosCode\\Blocks\\BlockData.");
    }

    public static function duplicateKey(string $key, string $existing, string $class): self
    {
        return new self("Block key [{$key}] is already registered by [{$existing}], cannot register [{$class}].");
    }

    public static function unregisteredClass(string $class): self
    {
        return new self("Block class [{$class}] is not registered.");
    }

    public static function unknownType(?string $type): self
    {
        $type ??= 'null';

        return new self("No block class is registered for type [{$type}]. Set a known type before assigning data as an array.");
    }

    public static function typeMismatch(string $type, string $class, string $expectedKey): self
    {
        return new self("Cannot store [{$class}] (key [{$expectedKey}]) on a block of type [{$type}].");
    }

    public static function unsupportedValue(string $given): self
    {
        return new self("Block data must be an array, a BlockData or an UnknownBlock, [{$given}] given.");
    }
}
