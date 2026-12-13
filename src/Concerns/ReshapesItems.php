<?php

declare(strict_types=1);

namespace Collection\Concerns;

use BackedEnum;
use Closure;
use Collection\Contracts\Caster;
use Collection\Exceptions\ItemNotFoundException;
use Collection\Path;
use DateTimeImmutable;
use DateTimeInterface;
use Exception;
use InvalidArgumentException;
use Stringable;
use UnitEnum;
use WeakMap;

/**
 * Reshaping data: rename/move paths, remap items to a new structure, cast values.
 *
 * @template TKey of array-key
 */
trait ReshapesItems
{
    /**
     * Custom casters registered with castUsing().
     *
     * @var array<string, callable|Caster>
     */
    protected static array $casters = [];

    // -----------------------------------------------------------------
    // rename()
    // -----------------------------------------------------------------

    /**
     * Rename or move paths. Returns a new collection.
     *
     * Wildcards and recursive descent in the source are mapped onto
     * the wildcards of the target in order. Renaming a key inside the same
     * parent keeps its position.
     *
     * @throws InvalidArgumentException when moves conflict or their wildcards do not line up
     *
     * @example rename('user.mail', 'user.email')
     * @example rename('users.*.mail', 'users.*.email')
     * @example rename(['meta.tmp' => 'cache.tmp', 'id' => 'uuid'])
     * @example rename('**.e_mail', '**.email')
     */
    public function rename(string|int|array $from, string|int|null $to = null): static
    {
        return $this->renamePaths($from, $to, strict: false);
    }

    /**
     * Rename paths while rejecting occupied destinations, including null values.
     *
     * @throws InvalidArgumentException on an occupied destination or conflicting paths
     */
    public function renameStrict(string|int|array $from, string|int|null $to = null): static
    {
        return $this->renamePaths($from, $to, strict: true);
    }

    private function renamePaths(string|int|array $from, string|int|null $to, bool $strict): static
    {
        $map = is_array($from) ? $from : [$from => $to];
        $items = $this->items;
        $missing = static::missing();

        foreach ($map as $source => $target) {
            if ($target === null) {
                throw new InvalidArgumentException("No target path given for [{$source}].");
            }

            $sourceSegments = $this->hasExactPathKey($items, $source) ? [(string) $source] : $this->toSegments($source);
            $targetSegments = $this->hasExactPathKey($items, $target) ? [(string) $target] : $this->toSegments($target);
            $moves = [];

            foreach ($this->dataMatches($items, $sourceSegments) as [$keys, , $captures]) {
                if ($keys === []) {
                    continue;
                }

                $path = static::literal($keys);
                $destination = $this->fillCaptures($targetSegments, $captures, (string) $source, (string) $target);
                $pathId = serialize($path);

                if ($destination === [] || (isset($moves[$pathId]) && $moves[$pathId][1] !== $destination)) {
                    throw new InvalidArgumentException('Conflicting rename paths.');
                }

                $moves[$pathId] = [$path, $destination];
            }

            foreach ($this->orderRenameMoves(array_values($moves)) as [$path, $destination]) {
                if ($path === $destination) {
                    continue;
                }

                if ($strict && $this->dataHas($items, $destination)) {
                    throw new InvalidArgumentException('The rename destination is occupied.');
                }

                $value = $this->dataGet($items, $path);

                if ($value === $missing) {
                    throw new InvalidArgumentException('A rename source was removed by another move.');
                }

                $this->movePath($items, $path, $destination, $value);
            }
        }

        return $this->newInstance($items);
    }

    /**
     * Apply parent moves first and relocate the remaining paths within those parents.
     */
    private function orderRenameMoves(array $moves): array
    {
        $count = count($moves);

        if ($count < 2) {
            return $moves;
        }

        $sourceDepth = count($moves[0][0]);
        $targetDepth = count($moves[0][1]);

        if (
            $targetDepth <= $sourceDepth
            && array_all($moves, static fn ($move) => count($move[0]) === $sourceDepth && count($move[1]) === $targetDepth)
        ) {
            $this->validateFixedDepthMoves($moves, $targetDepth);

            return $moves;
        }

        usort($moves, static fn ($a, $b) => count($a[0]) <=> count($b[0]));
        $written = [];

        for ($index = 0; $index < $count; $index++) {
            [$path, $destination] = $moves[$index];

            if ($path === $destination) {
                continue;
            }

            foreach ($written as $writtenIndex => $previous) {
                if (self::startsWithPath($previous, $path)) {
                    $written[$writtenIndex] = [...$destination, ...array_slice($previous, count($path))];
                } elseif (self::startsWithPath($previous, $destination)) {
                    throw new InvalidArgumentException('A rename would overwrite another move.');
                }
            }

            for ($next = $index + 1; $next < $count; $next++) {
                [$nextPath, $nextDestination] = $moves[$next];

                if (self::startsWithPath($nextPath, $path)) {
                    $nextPath = [...$destination, ...array_slice($nextPath, count($path))];
                } elseif (self::startsWithPath($nextPath, $destination)) {
                    throw new InvalidArgumentException('A rename would overwrite another source.');
                }

                if (self::startsWithPath($nextDestination, $path)) {
                    $nextDestination = [...$destination, ...array_slice($nextDestination, count($path))];
                }

                $moves[$next] = [$nextPath, $nextDestination];
            }

            $written[] = $destination;
        }

        return $moves;
    }

    /**
     * Fixed-depth destinations cannot be inside the moving branches.
     */
    private function validateFixedDepthMoves(array $moves, int $depth): void
    {
        $remaining = [];
        $written = [];

        foreach ($moves as [$path]) {
            $prefix = serialize(array_slice($path, 0, $depth));
            $remaining[$prefix] = ($remaining[$prefix] ?? 0) + 1;
        }

        foreach ($moves as [$path, $destination]) {
            $remaining[serialize(array_slice($path, 0, $depth))]--;

            if ($path === $destination) {
                continue;
            }

            $key = serialize($destination);

            if (($remaining[$key] ?? 0) > 0) {
                throw new InvalidArgumentException('A rename would overwrite another source.');
            }

            if (isset($written[$key])) {
                throw new InvalidArgumentException('A rename would overwrite another move.');
            }

            $written[$key] = true;
        }
    }

    private static function startsWithPath(array $path, array $prefix): bool
    {
        return array_slice($path, 0, count($prefix)) === $prefix;
    }

    /**
     * Replace the wildcards of a target path with the keys a source match captured.
     *
     * @return list<string>
     */
    private function fillCaptures(array $targetSegments, array $captures, string $source, string $target): array
    {
        $destination = [];
        $index = 0;

        foreach ($targetSegments as $segment) {
            if (is_string($segment)) {
                $destination[] = $segment;

                continue;
            }

            if (!array_key_exists($index, $captures)) {
                throw new InvalidArgumentException(
                    "Target [{$target}] has more wildcards than source [{$source}].",
                );
            }

            foreach ($captures[$index++] as $key) {
                $destination[] = (string) $key;
            }
        }

        if ($index !== count($captures)) {
            throw new InvalidArgumentException(
                "Target [{$target}] must contain a wildcard for every wildcard of source [{$source}].",
            );
        }

        return $destination;
    }

    /**
     * Move one concrete path; a rename within the same array keeps the key's position.
     */
    private function movePath(array &$items, array $source, array $destination, mixed $value): void
    {
        if ($source === $destination) {
            return;
        }

        $parent = array_slice($source, 0, -1);

        if ($parent === array_slice($destination, 0, -1)) {
            $siblings = $parent === [] ? $items : $this->dataGet($items, $parent);

            if (is_array($siblings)) {
                $from = end($source);
                $to = end($destination);
                $reordered = [];

                foreach ($siblings as $key => $sibling) {
                    if ((string) $key === $from) {
                        $reordered[$to] = $sibling;
                    } elseif ((string) $key !== $to) {
                        $reordered[$key] = $sibling;
                    }
                }

                if ($parent === []) {
                    $items = $reordered;
                } else {
                    $this->dataSet($items, $parent, $reordered, true, true);
                }

                return;
            }
        }

        $this->dataForget($items, $source, true);
        $this->dataSet($items, $destination, $value, true, true);
    }

    // -----------------------------------------------------------------
    // remap()
    // -----------------------------------------------------------------

    /**
     * Build a new structure for every item from [target path => source].
     *
     * A source is a path (wildcards and ** allowed), a list of literal
     * segments, or a callback fn($item, $key). Missing sources give null.
     * Target paths are literal: dots create nesting, the wildcard has no meaning.
     *
     * @return static<TKey, array<array-key, mixed>>
     *
     * @example remap([
     *     'id'          => 'user_id',
     *     'name'        => 'profile.full_name',
     *     'address.city'=> 'addresses.0.city',
     *     'tags'        => 'roles.*.slug',
     *     'label'       => fn($u) => "#{$u['user_id']} {$u['profile']['full_name']}",
     * ])
     */
    public function remap(array $map): static
    {
        return $this->remapItems($map, strict: false);
    }

    /**
     * Remap every item, requiring each source path to exist.
     *
     * @return static<TKey, array<array-key, mixed>>
     *
     * @throws ItemNotFoundException for a missing source path
     * @throws InvalidArgumentException for overlapping targets
     */
    public function remapStrict(array $map): static
    {
        return $this->remapItems($map, strict: true);
    }

    /**
     * @return static<TKey, array<array-key, mixed>>
     */
    private function remapItems(array $map, bool $strict): static
    {
        return $this->map($this->compileRemap($map, $strict));
    }

    protected function compileRemap(array $map, bool $strict): Closure
    {
        $fields = [];
        $targets = [];
        $iterators = $strict ? new WeakMap : null;

        foreach ($map as $target => $source) {
            $segments = $this->toSegments((string) $target, wildcards: false);
            if ($strict) {
                self::registerRemapTarget($targets, $segments, $target);
            }

            $retrieve = $iterators !== null && $source !== null && !$this->useAsCallable($source)
                ? $this->requiredRemapSource($source, $target, $iterators)
                : $this->valueRetriever($source);
            $fields[] = [$segments, $retrieve];
        }

        return function ($item, $key) use ($fields) {
            $row = [];

            foreach ($fields as [$target, $retrieve]) {
                $this->dataSet($row, $target, $retrieve($item, $key), cloneObjects: true);
            }

            return $row;
        };
    }

    /**
     * A target cannot be both a field and a parent, in either input order.
     */
    private static function registerRemapTarget(array &$node, array $segments, string|int $target): void
    {
        foreach ($segments as $segment) {
            if (isset($node['field'])) {
                throw new InvalidArgumentException("Conflicting remap targets [{$node['field']}] and [{$target}].");
            }

            $node['example'] ??= $target;
            $node['children'][$segment] ??= [];
            $node = &$node['children'][$segment];
        }

        $conflict = $node['field'] ?? $node['example'] ?? null;
        if ($conflict !== null) {
            throw new InvalidArgumentException("Conflicting remap targets [{$conflict}] and [{$target}].");
        }

        $node['field'] = $target;
    }

    private function requiredRemapSource(mixed $source, string|int $target, WeakMap $iterators): Closure
    {
        $segments = $this->pathSegments($source);
        $label = is_string($source) || is_int($source) ? (string) $source : $this->describePath($segments);

        return function ($item, $key) use ($segments, $label, $target, $iterators) {
            $value = $this->readMatchingValue($item, $segments, $iterators);

            if ($value === static::missing()) {
                throw new ItemNotFoundException(sprintf(
                    'Missing remap source [%s] for item [%s] (target [%s]).',
                    $label,
                    $key,
                    $target,
                ));
            }

            return $value;
        };
    }

    // -----------------------------------------------------------------
    // cast()
    // -----------------------------------------------------------------

    /**
     * Cast values at paths inside every item. Returns a new collection.
     *
     * A caster is one of:
     *   'int', 'float', 'float:2', 'decimal:2', 'string', 'bool', 'array', 'json',
     *   'object', 'collection', 'datetime', 'datetime:Y-m-d', 'date', 'timestamp'
     *   Status::class           backed enum (from); Status::class . ':try' uses tryFrom; pure enum by case name
     *   Money::class            any other class: new Money($value) unless already an instance
     *   'trim', 'strtolower'    any global function (receives only the value)
     *   'money:USD'             a caster registered with castUsing()
     *   fn($value, $item, $key) a callable
     *   new MoneyCast()         a Caster object
     *   ['trim', 'int']         a list: applied left to right
     *
     * Named casters keep null as null; callables and Caster objects receive it.
     * Missing paths are left untouched. Objects on the path are cloned.
     *
     * @example cast(['price' => 'float', 'items.*.qty' => 'int', 'status' => Status::class])
     * @example cast('created_at', 'datetime:d.m.Y')
     * @example cast(['email' => ['trim', 'strtolower']])
     */
    public function cast(string|int|array|Path $casts, mixed $caster = null): static
    {
        return $this->map($this->compileCasts($casts, $caster));
    }

    protected function compileCasts(string|int|array|Path $casts, mixed $caster): Closure
    {
        $compiled = [];

        if (is_array($casts)) {
            foreach ($casts as $path => $definition) {
                $compiled[] = [$this->pathSegments($path), $this->resolveCaster($definition)];
            }
        } else {
            $compiled[] = [$this->pathSegments($casts), $this->resolveCaster($caster)];
        }

        return function ($item, $key) use ($compiled) {
            $original = $item;

            foreach ($compiled as [$segments, $cast]) {
                $this->dataTransform($item, $segments, static fn ($value) => $cast($value, $original, $key), true);
            }

            return $item;
        };
    }

    /**
     * Register a named caster usable in cast(): Collection::castUsing('money', fn($value, $item, $key, ...$args) => ...).
     *
     * Arguments after ':' are split by ',' and passed after $key: 'money:USD,2' -> ...$args = ['USD', '2'].
     *
     * @example castUsing('upper', fn($value) => strtoupper($value))
     * @example castUsing('money', fn($value, $item, $key, $currency = 'USD') => ...)  // used as 'money:EUR'
     */
    public static function castUsing(string $name, callable|Caster $caster): void
    {
        static::$casters[$name] = $caster;
    }

    /**
     * Turn a caster definition into fn($value, $item, $key).
     *
     * @throws InvalidArgumentException for an unknown caster
     */
    protected function resolveCaster(mixed $caster): Closure
    {
        if ($caster instanceof Caster) {
            return static fn ($value, $item, $key) => $caster->cast($value, $item, $key);
        }

        if (is_array($caster) && !is_callable($caster)) {
            $chain = array_map(fn ($step) => $this->resolveCaster($step), array_values($caster));

            return static function ($value, $item, $key) use ($chain) {
                foreach ($chain as $step) {
                    $value = $step($value, $item, $key);
                }

                return $value;
            };
        }

        if ($this->useAsCallable($caster)) {
            $callback = static::adaptCallback($caster);

            return static fn ($value, $item, $key) => $callback($value, $item, $key);
        }

        if (!is_string($caster) || $caster === '') {
            throw new InvalidArgumentException('A caster must be a string, a callable, a Caster or a list of them, got '.get_debug_type($caster).'.');
        }

        // Class and function names never contain ':', so the first one starts the argument.
        [$name, $argument] = array_pad(explode(':', $caster, 2), 2, null);

        if (isset(static::$casters[$name])) {
            $custom = static::$casters[$name];
            $args = $argument === null ? [] : array_map('trim', explode(',', $argument));

            return $custom instanceof Caster
                ? static fn ($value, $item, $key) => $custom->cast($value, $item, $key)
                : static fn ($value, $item, $key) => $custom($value, $item, $key, ...$args);
        }

        // Built-in names are lowercase; 'DateTime' is the class, 'datetime' the built-in.
        $builtin = $name === strtolower($name) ? $this->builtinCaster($name, $argument) : null;

        if ($builtin === null && (class_exists($name) || enum_exists($name) || interface_exists($name))) {
            $builtin = self::classCaster($name, $argument);
        }

        if ($builtin === null && function_exists($name)) {
            $builtin = static::adaptCallback($name);
        }

        if ($builtin === null) {
            throw new InvalidArgumentException("Unknown caster [{$caster}].");
        }

        return static fn ($value) => $value === null ? null : $builtin($value);
    }

    /**
     * @return (Closure(mixed): mixed)|null
     */
    private function builtinCaster(string $name, ?string $argument): ?Closure
    {
        return match ($name) {
            'strict_int' => static function ($value): int {
                if (is_int($value)) {
                    return $value;
                }

                if (is_string($value) && preg_match('/^[+-]?[0-9]+$/D', $value)) {
                    $digits = ltrim($value, '+-0');
                    $normalized = ($value[0] === '-' && $digits !== '' ? '-' : '').($digits === '' ? '0' : $digits);
                    $integer = (int) $normalized;

                    if ((string) $integer === $normalized) {
                        return $integer;
                    }
                }

                throw new InvalidArgumentException('Expected an integer or an in-range decimal integer string.');
            },
            'strict_bool' => static fn ($value) => match (is_string($value) ? strtolower($value) : $value) {
                true, 1, '1', 'true', 'yes', 'on' => true,
                false, 0, '0', 'false', 'no', 'off' => false,
                default => throw new InvalidArgumentException('Expected a boolean, 0, 1, true/false, yes/no or on/off.'),
            },
            'int', 'integer' => static fn ($v) => is_object($v) && $v instanceof DateTimeInterface ? $v->getTimestamp() : (int) (is_string($v) ? trim($v) : $v),
            'float', 'double', 'real' => $argument === null
                ? static fn ($v) => (float) $v
                : static fn ($v) => round((float) $v, (int) $argument),
            'decimal' => static fn ($v) => number_format((float) $v, (int) ($argument ?? 2), '.', ''),
            'string' => static fn ($v) => match (true) {
                is_array($v) => json_encode($v, JSON_THROW_ON_ERROR),
                $v instanceof DateTimeInterface => $v->format($argument ?? DateTimeInterface::ATOM),
                $v instanceof BackedEnum => (string) $v->value,
                $v instanceof UnitEnum => $v->name,
                is_object($v) && !$v instanceof Stringable => json_encode($v, JSON_THROW_ON_ERROR),
                default => (string) $v,
            },
            'bool', 'boolean' => static fn ($v) => is_string($v)
                ? filter_var($v, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (bool) $v
                : (bool) $v,
            'array' => fn ($v) => is_string($v) && json_validate($v) && is_array($decoded = json_decode($v, true))
                ? $decoded
                : $this->getArrayableItems($v),
            'json' => static fn ($v) => is_string($v) ? json_decode($v, true, 512, JSON_THROW_ON_ERROR) : $v,
            'object' => fn ($v) => match (true) {
                is_object($v) => $v,
                is_string($v) => (object) json_decode($v, false, 512, JSON_THROW_ON_ERROR),
                default => (object) json_decode(json_encode($this->getArrayableItems($v), JSON_THROW_ON_ERROR), false),
            },
            'collection' => fn ($v) => $this->newInstance(
                is_string($v) && json_validate($v) ? (array) json_decode($v, true) : $this->getArrayableItems($v),
            ),
            'datetime', 'immutable_datetime' => static fn ($v) => self::toDateTime($v, $argument),
            'date' => static fn ($v) => self::toDateTime($v, $argument)->setTime(0, 0),
            'timestamp' => static fn ($v) => self::toDateTime($v, $argument)->getTimestamp(),
            default => null,
        };
    }

    /**
     * Caster for a class name: enums, date classes and value objects.
     */
    private static function classCaster(string $class, ?string $argument): Closure
    {
        if (is_subclass_of($class, BackedEnum::class)) {
            return $argument === 'try'
                ? static fn ($v) => $v instanceof $class ? $v : $class::tryFrom($v)
                : static fn ($v) => $v instanceof $class ? $v : $class::from($v);
        }

        if (enum_exists($class)) {
            return static fn ($v) => $v instanceof $class ? $v : constant($class.'::'.$v);
        }

        if (is_a($class, DateTimeInterface::class, true)) {
            return static function ($v) use ($class, $argument) {
                if ($v instanceof $class) {
                    return $v;
                }

                $date = self::toDateTime($v, $argument);

                return method_exists($class, 'createFromInterface')
                    ? $class::createFromInterface($date)
                    : new $class($date->format('Y-m-d H:i:s.u'), $date->getTimezone());
            };
        }

        return static fn ($v) => $v instanceof $class ? $v : new $class($v);
    }

    /**
     * @throws InvalidArgumentException when the value cannot be parsed
     */
    private static function toDateTime(mixed $value, ?string $format): DateTimeImmutable
    {
        if ($value instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromInterface($value);
        }

        if (is_int($value) || is_float($value) || (is_string($value) && is_numeric($value) && $format === null)) {
            return new DateTimeImmutable('@'.(int) $value);
        }

        $string = (string) $value;

        if ($format !== null) {
            // Without '!' or '|' PHP fills the missing fields with the current time.
            $date = DateTimeImmutable::createFromFormat(
                str_contains($format, '!') || str_contains($format, '|') ? $format : '!'.$format,
                $string,
            );

            if ($date === false || DateTimeImmutable::getLastErrors() !== false) {
                throw new InvalidArgumentException("Cannot parse [{$string}] with format [{$format}].");
            }

            return $date;
        }

        try {
            return new DateTimeImmutable($string);
        } catch (Exception $e) {
            throw new InvalidArgumentException("Cannot parse [{$string}] as a date.", 0, $e);
        }
    }
}
