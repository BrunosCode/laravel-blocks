<?php

namespace BrunosCode\Blocks\Rules;

use BrunosCode\Blocks\Support\Locales;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Accepts a string, or an array of locale => string|null whose keys are all
 * allowed locales. When the field is required, an array must hold a non-empty
 * value for the fallback locale.
 */
final class TranslatableValue implements ValidationRule
{
    public function __construct(
        private readonly bool $requiresFallback = false,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value)) {
            return;
        }

        if (! is_array($value) || array_is_list($value) && $value !== []) {
            $fail('The :attribute field must be a string or an array of translations keyed by locale.');

            return;
        }

        $allowedLocales = Locales::available();
        $unknownLocales = array_diff(array_map('strval', array_keys($value)), $allowedLocales);

        if ($unknownLocales !== []) {
            $fail('The :attribute field has translations for locales that are not allowed: '.implode(', ', $unknownLocales).'.');

            return;
        }

        foreach ($value as $translation) {
            if ($translation !== null && ! is_string($translation)) {
                $fail('Every translation of the :attribute field must be a string.');

                return;
            }
        }

        $fallbackLocale = Locales::fallback();

        if ($this->requiresFallback && blank($value[$fallbackLocale] ?? null)) {
            $fail("The :attribute field needs a value for the fallback locale [{$fallbackLocale}].");
        }
    }
}
