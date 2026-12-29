<?php

namespace BrunosCode\Blocks\Support;

use Spatie\LaravelData\Data;
use Spatie\LaravelData\Support\DataConfig;

/**
 * Gives mapped properties the name that laravel-data reads and validates. It
 * ignores a property given by its PHP name, or by the name it is stored with,
 * when its input name is another.
 */
final class InputNames
{
    /**
     * @param  class-string<Data>  $class
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public static function apply(string $class, array $values): array
    {
        foreach (app(DataConfig::class)->getDataClass($class)->properties as $property) {
            $inputName = $property->inputMappedName ?? $property->name;

            foreach ([$property->name, $property->outputMappedName ?? $property->name] as $name) {
                if ($name !== $inputName && array_key_exists($name, $values)) {
                    $values = [$inputName => $values[$name], ...$values];
                    unset($values[$name]);
                }
            }

            $value = $values[$inputName] ?? null;
            $dataClass = $property->type->dataClass;

            if (! is_array($value) || $dataClass === null) {
                continue;
            }

            $values[$inputName] = $property->type->kind->isDataObject()
                ? self::apply($dataClass, $value)
                : array_map(fn (mixed $item): mixed => is_array($item) ? self::apply($dataClass, $item) : $item, $value);
        }

        return $values;
    }
}
