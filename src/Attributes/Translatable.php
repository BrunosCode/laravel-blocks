<?php

namespace BrunosCode\Blocks\Attributes;

use Attribute;

/**
 * Marks a property of a TranslatableBlockData class as translated: its value
 * is stored per locale in block_translations. A nested Data or a collection
 * marked this way is translated as a whole.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Translatable {}
