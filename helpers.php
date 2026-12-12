<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\Contracts\Arrayable;

if (!function_exists('collection')) {
    /**
     * Create a new Collection instance.
     *
     * @template TKey of array-key
     * @template TValue
     * @template TArrayableKey of array-key
     * @template TArrayableValue
     * @template TInput
     *
     * @see Collection::make()
     *
     * @param  iterable<TKey, TValue>|Arrayable<TArrayableKey, TArrayableValue>|TInput  $items
     * @param  string  $wildcard  Wildcard segment token (default '*')
     * @param  string  $delimiter  Path delimiter (default '.')
     * @return Collection<TKey, TValue>
     *
     * @phpstan-return ($items is Collection ? Collection<TKey, TValue> : (
     *     $items is Arrayable ? Collection<TArrayableKey, TArrayableValue> : (
     *         $items is iterable ? Collection<TKey, TValue> : Collection<array-key, mixed>
     *     )
     * ))
     */
    function collection(
        mixed $items = [],
        string $wildcard = '*',
        string $delimiter = '.'
    ): Collection {
        return Collection::make($items, $wildcard, $delimiter);
    }
}
