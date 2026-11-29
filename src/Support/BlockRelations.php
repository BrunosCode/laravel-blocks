<?php

namespace BrunosCode\Blocks\Support;

use BrunosCode\Blocks\Attributes\FromRelation;
use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\BlockData;
use BrunosCode\Blocks\Exceptions\InvalidBlockData;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Spatie\LaravelData\Support\DataConfig;

/**
 * Reads the #[FromRelation] properties of block classes.
 */
final class BlockRelations
{
    /**
     * @var array<class-string<BlockData>, array<string, BlockRelation>>
     */
    private static array $relations = [];

    /**
     * @param  class-string<BlockData>  $class
     * @return array<string, BlockRelation> keyed by property name
     */
    public static function for(string $class): array
    {
        return self::$relations[$class] ??= self::read($class);
    }

    /**
     * Whether reading a relation that was not loaded throws. Defaults to
     * everywhere but production, like Model::preventLazyLoading().
     */
    public static function throwsWhenNotLoaded(): bool
    {
        return (bool) (config('blocks.relations.throw_when_not_loaded') ?? ! app()->isProduction());
    }

    /**
     * @param  class-string<BlockData>  $class
     * @return array<string, BlockRelation>
     */
    private static function read(string $class): array
    {
        $properties = app(DataConfig::class)->getDataClass($class)->properties;
        $relations = [];

        foreach ($properties as $property) {
            $attribute = $property->attributes->first(FromRelation::class);

            if (! $attribute instanceof FromRelation) {
                continue;
            }

            if (! is_subclass_of($attribute->model, Model::class)) {
                throw InvalidBlockData::invalidRelation($class, $property->name, "[{$attribute->model}] is not an Eloquent model");
            }

            $key = $properties->get($attribute->key);

            if ($key === null || $key->attributes->has(FromRelation::class) || $key->attributes->has(Translatable::class)) {
                throw InvalidBlockData::invalidRelation($class, $property->name, "its key [{$attribute->key}] must be a stored, not translatable property");
            }

            $relations[$property->name] = new BlockRelation(
                blockClass: $class,
                property: $property->name,
                model: $attribute->model,
                key: $key->name,
                storedKey: $key->outputMappedName ?? $key->name,
                with: $attribute->with,
                isMany: self::isMany($class, $property->name),
            );
        }

        return $relations;
    }

    /**
     * @param  class-string<BlockData>  $class
     */
    private static function isMany(string $class, string $property): bool
    {
        $types = self::typeNames((new ReflectionProperty($class, $property))->getType());

        foreach ($types as $type) {
            if (is_a($type, Model::class, true)) {
                return false;
            }
        }

        foreach ($types as $type) {
            if (in_array($type, ['iterable', 'mixed'], true) || is_a(Collection::class, $type, true)) {
                return true;
            }
        }

        throw InvalidBlockData::invalidRelation($class, $property, 'it must be typed as a model or as a Collection');
    }

    /**
     * @return list<string>
     */
    private static function typeNames(?ReflectionType $type): array
    {
        if ($type instanceof ReflectionNamedType) {
            return [$type->getName()];
        }

        if ($type instanceof ReflectionUnionType) {
            return array_values(array_map(
                fn (ReflectionType $type): string => $type instanceof ReflectionNamedType ? $type->getName() : '',
                $type->getTypes(),
            ));
        }

        return [];
    }
}
