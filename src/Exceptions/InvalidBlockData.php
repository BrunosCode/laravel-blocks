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

    public static function translationsDisabled(string $class): self
    {
        return new self("Block class [{$class}] is translatable, but block translations are not installed. Run `php artisan blocks:install-translations`.");
    }

    public static function notTranslatableType(?string $type): self
    {
        $type ??= 'null';

        return new self("Blocks of type [{$type}] have no translations: their class does not extend BrunosCode\\Blocks\\TranslatableBlockData.");
    }

    /**
     * @param  list<string>  $fields
     */
    public static function notTranslatableFields(string $class, array $fields): self
    {
        return new self('Fields ['.implode(', ', $fields)."] of [{$class}] are not #[Translatable].");
    }

    /**
     * @param  list<string>  $allowed
     */
    public static function localeNotAllowed(string $locale, array $allowed): self
    {
        return new self("Locale [{$locale}] is not allowed for blocks. Allowed locales: ".implode(', ', $allowed).'.');
    }

    public static function modelWithoutTranslations(string $model, string $class): self
    {
        return new self("Model [{$model}] must extend BrunosCode\\Blocks\\Models\\Block to store the translatable block [{$class}].");
    }

    public static function invalidModel(string $class): self
    {
        return new self("The block model [{$class}] set in config('blocks.model') must extend BrunosCode\\Blocks\\Models\\Block.");
    }

    public static function invalidRelation(string $class, string $property, string $reason): self
    {
        return new self("#[FromRelation] property [{$class}::\${$property}] is invalid: {$reason}.");
    }

    public static function unsupportedValue(string $given): self
    {
        return new self("Block data must be an array, a BlockData or an UnknownBlock, [{$given}] given.");
    }
}
