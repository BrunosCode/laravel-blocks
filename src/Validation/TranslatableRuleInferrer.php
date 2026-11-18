<?php

namespace BrunosCode\Blocks\Validation;

use BrunosCode\Blocks\Attributes\Translatable;
use BrunosCode\Blocks\Rules\TranslatableValue;
use Spatie\LaravelData\Attributes\Validation\ArrayType;
use Spatie\LaravelData\Attributes\Validation\Rule;
use Spatie\LaravelData\Attributes\Validation\StringType;
use Spatie\LaravelData\RuleInferrers\RuleInferrer;
use Spatie\LaravelData\Support\DataProperty;
use Spatie\LaravelData\Support\Validation\PropertyRules;
use Spatie\LaravelData\Support\Validation\ValidationContext;

/**
 * laravel-data infers both `string` and `array` for a string|array property,
 * which no value can satisfy. For #[Translatable] properties this replaces
 * them with a single TranslatableValue rule.
 */
final class TranslatableRuleInferrer implements RuleInferrer
{
    public function handle(
        DataProperty $property,
        PropertyRules $rules,
        ValidationContext $context,
    ): PropertyRules {
        if (! $property->attributes->has(Translatable::class)) {
            return $rules;
        }

        $isRequired = ! $property->type->isNullable && ! $property->hasDefaultValue;

        return $rules
            ->removeType(StringType::class, ArrayType::class)
            ->add(new Rule(new TranslatableValue(requiresFallback: $isRequired)));
    }
}
