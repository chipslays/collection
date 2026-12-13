<?php

declare(strict_types=1);

namespace Collection\Internal;

use Closure;
use Collection\Collection;
use Collection\Path;

/**
 * Share the eager collection's selectors, comparisons and casters without
 * wrapping each streamed value in a temporary collection.
 *
 * @internal
 *
 * @extends Collection<array-key, mixed>
 */
final class RowOperations extends Collection
{
    public static function compactValue(mixed $value): mixed
    {
        return self::compactNestedValue($value);
    }

    public static function fillDefaults(mixed $value, mixed $defaults): mixed
    {
        return self::fillNestedDefaults($value, $defaults);
    }

    public static function expansion(Collection $context, string|int|array|Path $path, bool $preserveEmpty): Closure
    {
        return $context->compileExpansion($path, $preserveEmpty);
    }

    public static function callback(callable $callback): callable
    {
        return parent::adaptCallback($callback);
    }

    public static function selectValue(Collection $context, mixed $selector): callable
    {
        return $context->valueRetriever($selector);
    }

    public static function predicate(Collection $context, array $arguments, bool $strictPair = false): callable
    {
        if ($strictPair && count($arguments) === 2) {
            $arguments = [$arguments[0], '===', $arguments[1]];
        }

        return $context->operatorForWhere(...$arguments);
    }

    public static function remapper(Collection $context, array $fields, bool $strict): Closure
    {
        return $context->compileRemap($fields, $strict);
    }

    public static function caster(Collection $context, string|int|array|Path $casts, mixed $caster): Closure
    {
        return $context->compileCasts($casts, $caster);
    }

    public static function pathMapper(Collection $context, string|int|array|Path $path, callable $callback): Closure
    {
        $segments = $context->pathSegments($path);
        $callback = self::adaptCallback($callback);

        return static function ($item, $key) use ($context, $segments, $callback) {
            $context->dataTransform($item, $segments, static fn ($value) => $callback($value, $key), true);

            return $item;
        };
    }

    public static function key(mixed $value): int|string
    {
        return self::normalizeKey($value);
    }

    public static function hash(mixed $value): int|string|null
    {
        return self::strictComparisonHash($value);
    }

    public static function membership(iterable $values, bool $strict, bool $keep): Closure
    {
        return self::membershipTest($values, $strict, $keep, true);
    }

    public static function presence(Collection $context, string|int|array|Path $path, bool $present): Closure
    {
        return $context->presenceTest($path, $present);
    }

    public static function childTest(Collection $context, string|int|array|Path $path, array $condition): Closure
    {
        return $context->childPredicate($path, $condition);
    }

    public static function equality(Collection $context, mixed $value): callable
    {
        return $context->equalityPredicate($value);
    }
}
