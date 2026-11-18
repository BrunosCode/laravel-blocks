<?php

namespace BrunosCode\Blocks;

use Spatie\LaravelData\Data;

/**
 * Base class for every block type. Subclasses declare their fields as typed
 * properties and carry the #[Block] attribute with their key.
 */
abstract class BlockData extends Data {}
