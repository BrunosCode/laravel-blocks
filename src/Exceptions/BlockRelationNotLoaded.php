<?php

namespace BrunosCode\Blocks\Exceptions;

use LogicException;

final class BlockRelationNotLoaded extends LogicException
{
    public static function make(string $class, string $property): self
    {
        return new self("Block relation [{$class}::\${$property}] is not loaded. Query the blocks with withBlockRelations() or call loadBlockRelations().");
    }
}
