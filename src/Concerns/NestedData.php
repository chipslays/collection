<?php

declare(strict_types=1);

namespace Collection\Concerns;

use Closure;
use Collection\Path;
use InvalidArgumentException;
use ReflectionReference;
use WeakMap;

/**
 * @template TKey of array-key
 * @template TValue
 */
trait NestedData
{
    /** @return static<TKey, TValue> */
    public function compact(): static
    {
        return $this->filteredInstance(array_filter($this->items, static fn ($value) => $value !== null));
    }

    /** @return static<TKey, mixed> */
    public function compactRecursive(): static
    {
        return $this->newInstance(self::compactNestedValue($this->items));
    }

    protected static function compactNestedValue(mixed $value, array $ancestors = []): mixed
    {
        if (!is_array($value) && !$value instanceof self) {
            return $value;
        }

        $items = $value instanceof self ? $value->all() : $value;
        $result = [];
        foreach ($items as $key => $child) {
            if ($child === null) {
                continue;
            }

            if (is_array($child) || $child instanceof self) {
                $branch = self::nestedBranch($items, $key, $child, $ancestors);
                $child = self::compactNestedValue($child, $branch);
            }
            $result[$key] = $child;
        }

        return $value instanceof self ? $value->newInstance($result) : $result;
    }

    /** Fill missing literal keys, including integer keys. */
    public function defaults(iterable $defaults): static
    {
        return $this->union($defaults);
    }

    /** @return static<array-key, mixed> */
    public function defaultsRecursive(iterable $defaults): static
    {
        return $this->newInstance(self::fillNestedDefaults($this->items, $this->getArrayableItems($defaults)));
    }

    protected static function fillNestedDefaults(mixed $value, mixed $defaults, array $ancestors = []): mixed
    {
        if ((!is_array($value) && !$value instanceof self) || (!is_array($defaults) && !$defaults instanceof self)) {
            return $value;
        }

        $items = $value instanceof self ? $value->all() : $value;
        $fallback = $defaults instanceof self ? $defaults->all() : $defaults;
        foreach ($fallback as $key => $default) {
            if (!array_key_exists($key, $items)) {
                $items[$key] = $default;

                continue;
            }

            $child = $items[$key];
            if ((is_array($child) || $child instanceof self) && (is_array($default) || $default instanceof self)) {
                $branch = self::nestedBranch($items, $key, $child, $ancestors);
                self::detachArrayReference($items, $key);
                $items[$key] = self::fillNestedDefaults($child, $default, $branch);
            }
        }

        return $value instanceof self ? $value->newInstance($items) : $items;
    }

    /**
     * Emit one copy of each row per child at a single path.
     *
     * @return static<int, mixed>
     */
    public function expand(string|int|array|Path $path, bool $preserveEmpty = false): static
    {
        $expand = $this->compileExpansion($path, $preserveEmpty);
        $rows = [];
        foreach ($this->items as $key => $item) {
            foreach ($expand($item, $key) as $row) {
                $rows[] = $row;
            }
        }

        return $this->newInstance($rows);
    }

    protected function compileExpansion(string|int|array|Path $path, bool $preserveEmpty): Closure
    {
        $segments = $this->pathSegments($path);
        if (!self::isPlainPath($segments)) {
            throw new InvalidArgumentException('expand() requires a single path without wildcards.');
        }

        return function ($item, $key) use ($segments, $preserveEmpty) {
            $children = $this->dataGet($item, $segments);
            $empty = true;
            if (is_iterable($children)) {
                foreach ($children as $child) {
                    $empty = false;
                    $row = $item;
                    $this->dataTransform($row, $segments, static fn () => $child, true);
                    yield $row;
                }
            } elseif ($children !== null && $children !== static::missing()) {
                $label = $this->describePath($segments);
                throw new InvalidArgumentException("Expected an iterable at [{$label}] for item [{$key}].");
            }

            if ($empty && $preserveEmpty) {
                yield $item;
            }
        };
    }

    /**
     * @param  array<array-key, string|int|Path>  $paths
     * @return array<array-key, mixed>
     */
    public function getMany(array $paths, mixed $default = null): array
    {
        $result = [];
        $iterators = new WeakMap;

        foreach ($paths as $alias => $path) {
            $segments = $this->pathSegments($path);
            $name = is_string($alias) ? $alias : ($path instanceof Path ? $this->describePath($segments) : $path);
            if (array_key_exists($name, $result)) {
                throw new InvalidArgumentException("Duplicate output key [{$name}] in getMany().");
            }

            if ($path === '\\@') {
                $value = $this->items;
            } elseif (!$path instanceof Path && $this->hasExactPathKey($this->items, $path)) {
                $value = $this->items[$path];
            } else {
                $value = $this->readPath($this->items, $segments, 0, root: $this->items, iterators: $iterators);
            }

            $result[$name] = $value === static::missing() ? static::resolveValue($default) : $value;
        }

        return $result;
    }

    /**
     * Keep parents whose nested collection passes a query or contains a matching child.
     *
     * @return static<TKey, TValue>
     */
    public function whereHas(string|int|array|Path $path, mixed ...$condition): static
    {
        return $this->filter($this->childPredicate($path, $condition));
    }

    protected function childPredicate(string|int|array|Path $path, array $condition): Closure
    {
        $retrieve = $this->valueRetriever(is_array($path) ? Path::of(...array_values($path)) : $path);
        $condition = array_values($condition);
        $query = count($condition) === 1 && $this->useAsCallable($condition[0]) ? static::adaptCallback($condition[0]) : null;
        if (count($condition) > 3) {
            throw new InvalidArgumentException('Expected a query or a where condition.');
        }
        $test = $query === null && $condition !== [] ? $this->operatorForWhere(...$condition) : null;

        return function ($item, $key) use ($retrieve, $query, $test) {
            $children = $retrieve($item, $key);
            if (!is_iterable($children)) {
                return false;
            }

            if ($query === null) {
                foreach ($children as $index => $child) {
                    if ($test === null || $test($child, $index)) {
                        return true;
                    }
                }

                return false;
            }

            $nested = $this->newInstance(is_array($children) || $children instanceof self
                ? $this->getArrayableItems($children)
                : iterator_to_array($children, false));
            if ($nested->isEmpty()) {
                return false;
            }
            $result = $query($nested, $key);
            if ($result instanceof self) {
                return $result->isNotEmpty();
            }
            if (!is_bool($result)) {
                throw new InvalidArgumentException('A whereHas query must return a collection or a boolean.');
            }

            return $result;
        };
    }

    /**
     * Replace existing matches on a copy. The replacement is always a literal.
     */
    public function redact(string|int|Path|array $paths, mixed $replacement = '[REDACTED]'): static
    {
        $items = $this->items;
        foreach (is_array($paths) ? $paths : [$paths] as $path) {
            $segments = !$path instanceof Path && $this->hasExactPathKey($items, $path)
                ? [(string) $path]
                : $this->pathSegments($path);
            if ($segments === [] || $path === '\\@' || array_all($segments, static fn ($s) => is_array($s) && $s['t'] === 'd')) {
                throw new InvalidArgumentException('Cannot redact the collection root.');
            }

            $this->dataTransform($items, $segments, static fn () => $replacement, true);
        }

        return $this->newInstance($items);
    }

    public function mapKeysRecursive(callable $callback): static
    {
        return $this->newInstance($this->mapNestedKeys($this->items, static::adaptCallback($callback), []));
    }

    private function mapNestedKeys(array $items, callable $callback, array $ancestors): array
    {
        $result = [];
        foreach ($items as $key => $value) {
            $mapped = static::normalizeKey($callback($key, $value));
            if (is_array($value) || $value instanceof self) {
                $branch = self::nestedBranch($items, $key, $value, $ancestors);
                $value = $value instanceof self
                    ? $value->newInstance($this->mapNestedKeys($value->all(), $callback, $branch))
                    : $this->mapNestedKeys($value, $callback, $branch);
            }

            $result[$mapped] = $value;
        }

        return $result;
    }

    private static function nestedBranch(array $items, int|string $key, array|self $value, array $ancestors): array
    {
        $id = $value instanceof self ? spl_object_id($value) : ReflectionReference::fromArrayElement($items, $key)?->getId();
        if ($id !== null) {
            if (isset($ancestors[$id])) {
                throw new InvalidArgumentException('Cannot traverse a cyclic structure.');
            }

            $ancestors[$id] = true;
        }

        return $ancestors;
    }

    /**
     * @return array{added: array, removed: array, changed: array<array-key, array{old: mixed, new: mixed}>}
     */
    public function diffPaths(iterable $other): array
    {
        $other = $this->getArrayableItems($other);
        $root = $this->items + $other;
        $before = $this->dotItems($this->items, [], root: $root);
        $after = $this->dotItems($other, [], root: $root);
        $changed = [];
        foreach ($before as $path => $value) {
            if (array_key_exists($path, $after) && $value !== $after[$path]) {
                $changed[$path] = ['old' => $value, 'new' => $after[$path]];
            }
        }

        return ['added' => array_diff_key($after, $before), 'removed' => array_diff_key($before, $after), 'changed' => $changed];
    }

    /**
     * Build a sparse row/column table. Count records by default, sum a selected
     * value, or reduce each cell with a callback receiving its collection.
     *
     * @return static<array-key, covariant array<array-key, mixed>>
     */
    public function pivot(mixed $row, mixed $column, mixed $value = null, ?callable $aggregate = null): static
    {
        $rowKey = $this->valueRetriever($row);
        $columnKey = $this->valueRetriever($column);
        $select = $this->valueRetriever($value);
        $table = [];

        foreach ($this->items as $key => $item) {
            $r = static::normalizeKey($rowKey($item, $key));
            $c = static::normalizeKey($columnKey($item, $key));
            if ($aggregate === null) {
                $table[$r][$c] = ($table[$r][$c] ?? 0) + ($value === null ? 1 : $select($item, $key));
            } else {
                $table[$r][$c][] = $select($item, $key);
            }
        }

        if ($aggregate !== null) {
            foreach ($table as $r => $cells) {
                foreach ($cells as $c => $values) {
                    $table[$r][$c] = $aggregate($this->newInstance($values));
                }
            }
        }

        return $this->newInstance($table);
    }
}
