<?php

namespace BrunosCode\Blocks\Support;

/**
 * Resolves the locales accepted by #[Translatable] fields from config.
 */
final class Locales
{
    /**
     * @return list<string>
     */
    public static function available(): array
    {
        $configured = config('blocks.locales');

        if (is_array($configured) && $configured !== []) {
            return array_values(array_map('strval', $configured));
        }

        return array_values(array_unique([
            (string) config('app.locale'),
            self::fallback(),
        ]));
    }

    public static function fallback(): string
    {
        return (string) (config('blocks.fallback_locale') ?? config('app.fallback_locale') ?? config('app.locale'));
    }
}
