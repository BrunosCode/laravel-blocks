<?php

namespace BrunosCode\Blocks\Attributes;

use Attribute;

/**
 * A translatable field accepts either a plain string (same value for every
 * locale) or an array of locale => value. Type the property as string|array.
 */
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Translatable {}
