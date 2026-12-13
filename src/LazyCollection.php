<?php

declare(strict_types=1);

namespace Collection;

use Closure;
use Collection\Exceptions\ItemNotFoundException;
use Collection\Internal\CsvReader;
use Collection\Internal\ReplayBuffer;
use Collection\Internal\RowOperations;
use Collection\Internal\TextSource;
use Countable;
use Generator;
use InvalidArgumentException;
use IteratorAggregate;
use JsonSerializable;
use LogicException;
use UnexpectedValueException;

/**
 * @template TKey of array-key
 * @template TValue
 *
 * @implements IteratorAggregate<TKey, TValue>
 */
final class LazyCollection implements Countable, IteratorAggregate, JsonSerializable
{
    private readonly Closure $factory;

    private readonly Collection $context;

    /** @param iterable<TKey, TValue>|Closure(): iterable<TKey, TValue> $source */
    public function __construct(iterable|Closure $source = [], public readonly string $wildcard = '*', public readonly string $delimiter = '.')
    {
        $this->context = new Collection([], $wildcard, $delimiter);
        if ($source instanceof Generator) {
            $this->factory = static function () use (&$source) {
                if ($source === null) {
                    throw new LogicException('Generator already consumed. Use a factory or call remember() before reading.');
                }

                $iterator = $source;
                $source = null;

                return $iterator;
            };
        } else {
            $this->factory = $source instanceof Closure ? $source : static fn () => $source;
        }
    }

    /**
     * @template K of array-key
     * @template V
     *
     * @param  iterable<K, V>|Closure(): iterable<K, V>  $source
     * @return self<K, V>
     */
    public static function make(iterable|Closure $source = [], string $wildcard = '*', string $delimiter = '.'): self
    {
        return new self($source, $wildcard, $delimiter);
    }

    /**
     * Read a file, borrowed stream or factory that opens a fresh stream.
     *
     * @param  string|resource|Closure(): resource  $source
     * @return self<int, string>
     */
    public static function lines(
        mixed $source,
        bool $skipEmpty = false,
        bool $trim = false,
        int $skip = 0,
        bool $keepLineEndings = false,
        bool $lineNumbers = false,
        ?string $comment = null,
        ?string $encoding = null,
        bool $stripBom = true,
        ?int $maxLineBytes = null,
    ): self {
        if ($comment === '') {
            throw new InvalidArgumentException('A comment prefix cannot be empty.');
        }
        $input = new TextSource($source, $skip, $encoding, $stripBom, $maxLineBytes);

        return new self(static fn () => $input->lines($skipEmpty, $trim, $keepLineEndings, $lineNumbers, $comment));
    }

    /**
     * Stream delimited records, using the first record as column names by default.
     *
     * @param  string|resource|Closure(): resource  $source
     * @param  bool|list<string>|Closure(list<string>): list<string>  $header
     * @param  'throw'|'skip'|'pad'|Closure(list<string>, list<string>, int): ?array  $onMismatch
     * @return self<int, array<array-key, string|null>>
     */
    public static function csv(
        mixed $source,
        bool|array|Closure $header = true,
        string $delimiter = ',',
        string $enclosure = '"',
        string $escape = '',
        bool $skipEmpty = true,
        bool $trim = false,
        int $skip = 0,
        bool $lineNumbers = false,
        ?string $comment = null,
        ?string $encoding = null,
        bool $stripBom = true,
        string|Closure $onMismatch = 'throw',
        ?int $maxRecordBytes = null,
        string $wildcard = '*',
        string $pathDelimiter = '.',
    ): self {
        if ($comment === '') {
            throw new InvalidArgumentException('A comment prefix cannot be empty.');
        }
        $input = new TextSource($source, $skip, $encoding, $stripBom, $maxRecordBytes);
        $csv = new CsvReader(
            $input, $header, $delimiter, $enclosure, $escape,
            $skipEmpty, $trim, $lineNumbers, $comment, $onMismatch, $maxRecordBytes,
        );

        return new self($csv->rows(...), $wildcard, $pathDelimiter);
    }

    /** @return self<int, int> */
    public static function range(int $from, int $to, int $step = 1): self
    {
        if ($step < 1) {
            throw new InvalidArgumentException('Range step must be positive.');
        }

        return new self(static function () use ($from, $to, $step) {
            $delta = $from <= $to ? $step : -$step;
            for ($i = $from; $delta > 0 ? $i <= $to : $i >= $to; $i += $delta) {
                yield $i;
                if ($delta > 0 ? $i > PHP_INT_MAX - $delta : $i < PHP_INT_MIN - $delta) {
                    return;
                }
            }
        });
    }

    /** @return Generator<TKey, TValue> */
    public function getIterator(): Generator
    {
        $source = self::openSource($this->factory);
        foreach ($source as $key => $value) {
            yield $key => $value;
        }
    }

    private static function openSource(Closure $factory): iterable
    {
        $source = $factory();
        if (!is_iterable($source)) {
            throw new UnexpectedValueException('A lazy collection factory must return an iterable.');
        }

        return $source;
    }

    private function derive(iterable|Closure $source): self
    {
        return new self($source, $this->wildcard, $this->delimiter);
    }

    /** @return self<TKey, TValue> */
    public function remember(): self
    {
        return $this->derive(new ReplayBuffer($this->getIterator()));
    }

    /** @return self<TKey, TValue> */
    public function compact(): self
    {
        return $this->filter(static fn ($value) => $value !== null);
    }

    /** @return self<TKey, mixed> */
    public function compactRecursive(): self
    {
        return $this->compact()->map(RowOperations::compactValue(...));
    }

    /** @return self<array-key, mixed> */
    public function defaults(iterable $defaults): self
    {
        return $this->withDefaults($defaults, false);
    }

    /** @return self<array-key, mixed> */
    public function defaultsRecursive(iterable $defaults): self
    {
        return $this->withDefaults($defaults, true);
    }

    private function withDefaults(iterable $defaults, bool $recursive): self
    {
        $snapshot = null;

        return $this->derive(function () use ($defaults, $recursive, &$snapshot) {
            $snapshot ??= is_array($defaults) ? $defaults : iterator_to_array($defaults);
            $pending = $snapshot;
            foreach ($this as $key => $value) {
                if ($recursive && isset($snapshot[$key])) {
                    $value = RowOperations::fillDefaults($value, $snapshot[$key]);
                }
                unset($pending[$key]);
                yield $key => $value;
            }

            yield from $pending;
        });
    }

    /** @return self<int, mixed> */
    public function expand(string|int|array|Path $path, bool $preserveEmpty = false): self
    {
        return $this->flatMap(RowOperations::expansion($this->context, $path, $preserveEmpty));
    }

    /**
     * @template U
     *
     * @param  callable(TValue, TKey): U  $callback
     * @return self<TKey, U>
     */
    public function map(callable $callback): self
    {
        $callback = RowOperations::callback($callback);

        return $this->derive(function () use ($callback) {
            foreach ($this as $key => $value) {
                yield $key => $callback($value, $key);
            }
        });
    }

    /**
     * @template U
     *
     * @param  callable(TValue, TKey): iterable<array-key, U>  $callback
     * @return self<int, U>
     */
    public function flatMap(callable $callback): self
    {
        return $this->map($callback)->collapse();
    }

    public function filterMap(callable $callback): self
    {
        return $this->map($callback)->filter(static fn ($item) => $item !== null && $item !== false);
    }

    /** @return self<int, mixed> */
    public function collapse(): self
    {
        return $this->derive(function () {
            foreach ($this as $group) {
                if (!is_iterable($group)) {
                    throw new UnexpectedValueException('Expected an iterable to collapse.');
                }
                foreach ($group as $value) {
                    yield $value;
                }
            }
        });
    }

    /** @return self<int, TValue> */
    public function values(): self
    {
        return $this->derive(function () {
            foreach ($this as $value) {
                yield $value;
            }
        });
    }

    /** @return self<int, TKey> */
    public function keys(): self
    {
        return $this->derive(function () {
            foreach ($this as $key => $value) {
                yield $key;
            }
        });
    }

    /** @return self<array-key, TValue> */
    public function keyBy(mixed $keyBy): self
    {
        $select = RowOperations::selectValue($this->context, $keyBy);

        return $this->derive(function () use ($select) {
            foreach ($this as $key => $value) {
                yield RowOperations::key($select($value, $key)) => $value;
            }
        });
    }

    public function pluck(mixed $value, mixed $key = null): self
    {
        $select = RowOperations::selectValue($this->context, $value);
        $index = $key === null ? null : RowOperations::selectValue($this->context, $key);

        return $this->derive(function () use ($select, $index) {
            foreach ($this as $k => $item) {
                if ($index === null) {
                    yield $select($item, $k);
                } else {
                    yield RowOperations::key($index($item, $k)) => $select($item, $k);
                }
            }
        });
    }

    public function mapPath(string|int|array|Path $path, callable $callback): self
    {
        return $this->map(RowOperations::pathMapper($this->context, $path, $callback));
    }

    public function cast(string|int|array|Path $casts, mixed $caster = null): self
    {
        return $this->map(RowOperations::caster($this->context, $casts, $caster));
    }

    /** @return self<TKey, array<array-key, mixed>> */
    public function remap(array $map): self
    {
        return $this->map(RowOperations::remapper($this->context, $map, false));
    }

    /** @return self<TKey, array<array-key, mixed>> */
    public function remapStrict(array $map): self
    {
        // Iterator snapshots must be local to a single pass.
        return $this->derive(function () use ($map) {
            $transform = RowOperations::remapper($this->context, $map, true);
            foreach ($this as $key => $item) {
                yield $key => $transform($item, $key);
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function filter(mixed $callback = null, mixed $operator = null, mixed $value = null): self
    {
        return $this->matching(func_get_args(), true, true);
    }

    /** @return self<TKey, TValue> */
    public function reject(mixed $callback = null, mixed $operator = null, mixed $value = null): self
    {
        return $this->matching(func_get_args(), true, false);
    }

    /** @return self<TKey, TValue> */
    public function where(mixed $key, mixed $operator = null, mixed $value = null): self
    {
        return $this->matching(func_get_args(), false, true);
    }

    /** @return self<TKey, TValue> */
    public function whereStrict(mixed $key, mixed $value): self
    {
        return $this->where($key, '===', $value);
    }

    /** @return self<TKey, TValue> */
    public function whereHas(string|int|array|Path $path, mixed ...$condition): self
    {
        return $this->filter(RowOperations::childTest($this->context, $path, $condition));
    }

    /** @return self<TKey, TValue> */
    public function whereNull(mixed $key = null): self
    {
        return $this->whereStrict($key, null);
    }

    /** @return self<TKey, TValue> */
    public function whereNotNull(mixed $key = null): self
    {
        return $this->where($key, '!==', null);
    }

    /** @return self<TKey, TValue> */
    public function wherePresent(string|int|array|Path $path): self
    {
        return $this->filterPresence($path, true);
    }

    /** @return self<TKey, TValue> */
    public function whereMissing(string|int|array|Path $path): self
    {
        return $this->filterPresence($path, false);
    }

    private function filterPresence(string|int|array|Path $path, bool $present): self
    {
        return $this->derive(function () use ($path, $present) {
            $test = RowOperations::presence($this->context, $path, $present);
            foreach ($this as $key => $item) {
                if ($test($item)) {
                    yield $key => $item;
                }
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function whereIn(mixed $key, iterable $values, bool $strict = false): self
    {
        return $this->filterMembership($key, $values, $strict, true);
    }

    /** @return self<TKey, TValue> */
    public function whereInStrict(mixed $key, iterable $values): self
    {
        return $this->whereIn($key, $values, true);
    }

    /** @return self<TKey, TValue> */
    public function whereNotIn(mixed $key, iterable $values, bool $strict = false): self
    {
        return $this->filterMembership($key, $values, $strict, false);
    }

    /** @return self<TKey, TValue> */
    public function whereNotInStrict(mixed $key, iterable $values): self
    {
        return $this->whereNotIn($key, $values, true);
    }

    private function filterMembership(mixed $key, iterable $values, bool $strict, bool $keep): self
    {
        $select = RowOperations::selectValue($this->context, $key);
        $test = null;

        return $this->filter(static function ($item, $k) use ($select, $values, $strict, $keep, &$test) {
            $test ??= RowOperations::membership($values, $strict, $keep);

            return $test($select($item, $k));
        });
    }

    private function matching(array $arguments, bool $strict, bool $keep): self
    {
        $test = $arguments === [] || ($strict && $arguments === [null])
            ? static fn ($value) => (bool) $value
            : RowOperations::predicate($this->context, $arguments, $strict);

        return $this->derive(function () use ($test, $keep) {
            foreach ($this as $key => $value) {
                if ((bool) $test($value, $key) === $keep) {
                    yield $key => $value;
                }
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function unique(mixed $key = null, bool $strict = false): self
    {
        $select = RowOperations::selectValue($this->context, $key);

        return $this->derive(function () use ($strict, $select) {
            $seen = [];
            $other = [];
            foreach ($this as $k => $item) {
                $id = $select($item, $k);
                $hash = $strict ? RowOperations::hash($id) : null;
                if ($hash !== null) {
                    if (isset($seen[$hash])) {
                        continue;
                    }
                    $seen[$hash] = true;
                } elseif (in_array($id, $other, $strict)) {
                    continue;
                } else {
                    $other[] = $id;
                }
                yield $k => $item;
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function uniqueStrict(mixed $key = null): self
    {
        return $this->unique($key, true);
    }

    /** @return self<TKey, TValue> */
    public function take(int $limit): self
    {
        if ($limit < 0) {
            throw new InvalidArgumentException('Lazy take requires a non-negative limit.');
        }

        return $this->derive(function () use ($limit) {
            if ($limit === 0) {
                return;
            }
            foreach ($this as $key => $value) {
                yield $key => $value;
                if (--$limit === 0) {
                    return;
                }
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function skip(int $count): self
    {
        if ($count < 0) {
            throw new InvalidArgumentException('Lazy skip requires a non-negative count.');
        }

        return $this->derive(function () use ($count) {
            foreach ($this as $key => $value) {
                if ($count > 0) {
                    $count--;

                    continue;
                }
                yield $key => $value;
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function takeUntil(mixed $value): self
    {
        $test = RowOperations::equality($this->context, $value);

        return $this->takeWhile(static fn ($item, $key) => !$test($item, $key));
    }

    /** @return self<TKey, TValue> */
    public function takeWhile(mixed $value): self
    {
        $test = RowOperations::equality($this->context, $value);

        return $this->derive(function () use ($test) {
            foreach ($this as $key => $item) {
                if (!$test($item, $key)) {
                    return;
                }
                yield $key => $item;
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function skipUntil(mixed $value): self
    {
        $test = RowOperations::equality($this->context, $value);

        return $this->skipWhile(static fn ($item, $key) => !$test($item, $key));
    }

    /** @return self<TKey, TValue> */
    public function skipWhile(mixed $value): self
    {
        $test = RowOperations::equality($this->context, $value);

        return $this->derive(function () use ($test) {
            $skipping = true;
            foreach ($this as $key => $item) {
                if ($skipping && $test($item, $key)) {
                    continue;
                }
                $skipping = false;
                yield $key => $item;
            }
        });
    }

    /** @return self<int, Collection<array-key, TValue>> */
    public function chunk(int $size, bool $preserveKeys = true): self
    {
        if ($size < 1) {
            throw new InvalidArgumentException('Chunk size must be positive.');
        }

        return $this->derive(function () use ($size, $preserveKeys) {
            $chunk = [];
            foreach ($this as $key => $value) {
                if ($preserveKeys) {
                    if (array_key_exists($key, $chunk)) {
                        throw new InvalidArgumentException('Duplicate key within a chunk. Use values() or preserveKeys: false.');
                    }
                    $chunk[$key] = $value;
                } else {
                    $chunk[] = $value;
                }
                if (count($chunk) === $size) {
                    yield new Collection($chunk, $this->wildcard, $this->delimiter);
                    $chunk = [];
                }
            }

            if ($chunk !== []) {
                yield new Collection($chunk, $this->wildcard, $this->delimiter);
            }
        });
    }

    /** @return self<int, Collection<int, TValue>> */
    public function sliding(int $size = 2, int $step = 1): self
    {
        if ($size < 1 || $step < 1) {
            throw new InvalidArgumentException('Window size and step must be positive.');
        }

        return $this->derive(function () use ($size, $step) {
            $window = [];
            $skip = 0;
            foreach ($this as $item) {
                if ($skip > 0) {
                    $skip--;

                    continue;
                }
                $window[] = $item;
                if (count($window) === $size) {
                    yield new Collection($window, $this->wildcard, $this->delimiter);
                    $window = array_slice($window, $step);
                    $skip = max(0, $step - $size);
                }
            }
        });
    }

    /** @return self<TKey, TValue> */
    public function tapEach(callable $callback): self
    {
        $callback = RowOperations::callback($callback);

        return $this->map(static function ($value, $key) use ($callback) {
            $callback($value, $key);

            return $value;
        });
    }

    /** @return $this */
    public function each(callable $callback): self
    {
        $callback = RowOperations::callback($callback);
        foreach ($this as $key => $value) {
            if ($callback($value, $key) === false) {
                break;
            }
        }

        return $this;
    }

    /**
     * @template TDefault
     *
     * @param  TDefault|Closure(): TDefault  $default
     * @return TValue|TDefault
     */
    public function first(?callable $callback = null, mixed $default = null): mixed
    {
        $test = $callback === null ? null : RowOperations::callback($callback);
        foreach ($this as $key => $value) {
            if ($test === null || $test($value, $key)) {
                return $value;
            }
        }

        return $default instanceof Closure ? $default() : $default;
    }

    public function last(?callable $callback = null, mixed $default = null): mixed
    {
        $test = $callback === null ? null : RowOperations::callback($callback);
        $found = false;
        $last = null;
        foreach ($this as $key => $value) {
            if ($test === null || $test($value, $key)) {
                $found = true;
                $last = $value;
            }
        }

        return $found ? $last : ($default instanceof Closure ? $default() : $default);
    }

    /** @return TValue */
    public function firstOrFail(mixed $key = null, mixed $operator = null, mixed $value = null): mixed
    {
        $items = func_num_args() === 0 || (func_num_args() === 1 && $key === null) ? $this : $this->where(...func_get_args());

        return $items->first(default: static fn () => throw new ItemNotFoundException);
    }

    /** @return TValue|null */
    public function firstWhere(mixed $key, mixed $operator = null, mixed $value = null): mixed
    {
        return $this->where(...func_get_args())->first();
    }

    public function isEmpty(): bool
    {
        return !$this->getIterator()->valid();
    }

    public function isNotEmpty(): bool
    {
        return !$this->isEmpty();
    }

    public function contains(mixed $key, mixed $operator = null, mixed $value = null): bool
    {
        if (func_num_args() === 1 && (is_string($key) || !is_callable($key))) {
            return $this->filter(static fn ($item) => $item == $key)->isNotEmpty();
        }

        return $this->where(...func_get_args())->isNotEmpty();
    }

    public function every(mixed $key, mixed $operator = null, mixed $value = null): bool
    {
        return $this->matching(func_get_args(), false, false)->isEmpty();
    }

    public function reduce(callable $callback, mixed $initial = null): mixed
    {
        $callback = RowOperations::callback($callback);
        foreach ($this as $key => $item) {
            $initial = $callback($initial, $item, $key);
        }

        return $initial;
    }

    public function count(): int
    {
        return iterator_count($this->getIterator());
    }

    public function sum(mixed $callback = null): int|float
    {
        $select = RowOperations::selectValue($this->context, $callback);
        $sum = 0;
        foreach ($this as $key => $item) {
            $sum += $select($item, $key);
        }

        return $sum;
    }

    public function avg(mixed $callback = null): int|float|null
    {
        $select = RowOperations::selectValue($this->context, $callback);
        $sum = $count = 0;
        foreach ($this as $key => $item) {
            $value = $select($item, $key);
            if ($value !== null) {
                $sum += $value;
                $count++;
            }
        }

        return $count === 0 ? null : $sum / $count;
    }

    public function min(mixed $callback = null): mixed
    {
        return $this->extreme($callback, true);
    }

    public function max(mixed $callback = null): mixed
    {
        return $this->extreme($callback, false);
    }

    private function extreme(mixed $callback, bool $minimum): mixed
    {
        $select = RowOperations::selectValue($this->context, $callback);
        $best = null;
        foreach ($this as $key => $item) {
            $value = $select($item, $key);
            if ($value !== null && ($best === null || ($minimum ? $value < $best : $value > $best))) {
                $best = $value;
            }
        }

        return $best;
    }

    /** @return array<TKey, TValue> */
    public function all(): array
    {
        return iterator_to_array($this->getIterator());
    }

    /** @return Collection<TKey, TValue> */
    public function collect(): Collection
    {
        return new Collection($this->all(), $this->wildcard, $this->delimiter);
    }

    public function toArray(): array
    {
        return $this->collect()->toArray();
    }

    public function jsonSerialize(): array
    {
        return $this->collect()->jsonSerialize();
    }

    public function toJson(int $flags = 0, int $depth = 512): string
    {
        return $this->collect()->toJson($flags, $depth);
    }
}
