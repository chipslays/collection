<?php

declare(strict_types=1);

namespace Collection\Concerns;

use ArrayAccess;
use BackedEnum;
use Closure;
use Collection\Exceptions\ItemNotFoundException;
use Collection\Path;
use Error;
use InvalidArgumentException;
use ReflectionException;
use ReflectionFunction;
use ReflectionProperty;
use ReflectionReference;
use stdClass;
use Stringable;
use Traversable;
use UnitEnum;
use WeakMap;

/**
 * Dot-notation path engine shared by every collection method.
 *
 * Path syntax (with the default '*' wildcard and '.' delimiter):
 *   'user.name'               plain keys
 *   'users.*.name'            wildcard - every child, original keys preserved
 *   'users.*[id].name'        named wildcard - result keyed by each child's 'id'
 *   '**.email'                recursive descent - any depth, keyed by full path
 *   'hosts.example\.com'      backslash escapes the delimiter, wildcard or '['
 *   ['hosts', 'example.com']  an array of segments is taken literally
 *
 * Traversal works through arrays, ArrayAccess objects, nested collections
 * and public object properties. Wildcards iterate arrays, collections,
 * Traversable objects and public object properties.
 *
 * Parsed segments: a string is a plain key; an array is a selector:
 *   ['t' => 'w', 'k' => ?keySegments]  wildcard
 *   ['t' => 'd']                      recursive descent
 */
trait ResolvesPaths
{
    private const string LITERAL_PATH_PREFIX = '\\@/';

    /**
     * Parsed paths, keyed by mode + wildcard + delimiter + path.
     *
     * @var array<string, list<string|array<string, mixed>>>
     */
    private static array $pathCache = [];

    /**
     * Unique marker that tells "missing" apart from a stored null.
     */
    protected static function missing(): object
    {
        static $missing = null;

        return $missing ??= new stdClass;
    }

    // -----------------------------------------------------------------
    // Parsing
    // -----------------------------------------------------------------

    /**
     * Turn a path (string, int or list of literal segments) into parsed segments.
     *
     * @param  string|int|array<array-key, string|int>  $path
     */
    protected function toSegments(string|int|array $path, bool $wildcards = true): array
    {
        if (is_array($path)) {
            return static::literal(array_values($path));
        }

        $path = (string) $path;
        $cacheKey = ($wildcards ? '1' : '0').$this->wildcard."\0".$this->delimiter."\0".$path;

        if (isset(self::$pathCache[$cacheKey])) {
            return self::$pathCache[$cacheKey];
        }

        if (count(self::$pathCache) >= 2048) {
            self::$pathCache = [];
        }

        $segments = str_starts_with($path, self::LITERAL_PATH_PREFIX)
            ? array_map('rawurldecode', explode('/', substr($path, strlen(self::LITERAL_PATH_PREFIX))))
            : $this->tokenizePath($path, $wildcards);

        return self::$pathCache[$cacheKey] = $segments;
    }

    private function hasExactPathKey(array $items, string|int $path): bool
    {
        return !str_starts_with((string) $path, self::LITERAL_PATH_PREFIX) && array_key_exists($path, $items);
    }

    /**
     * Resolve an input path while keeping explicit Path objects literal.
     */
    private function pathSegments(string|int|array|Path $path): array
    {
        return $path instanceof Path ? static::literal($path->segments()) : $this->toSegments($path);
    }

    /**
     * Whether every segment is a plain key (no wildcard or descent).
     */
    protected static function isPlainPath(array $segments): bool
    {
        foreach ($segments as $segment) {
            if (!is_string($segment)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Split a path string into segments, honouring escapes, named wildcards and recursive descent.
     */
    private function tokenizePath(string $path, bool $wildcards): array
    {
        $delimiter = $this->delimiter;
        $wildcard = $this->wildcard;
        $dLength = strlen($delimiter);
        $length = strlen($path);

        $segments = [];
        $buffer = '';
        $literal = false;
        $named = null;
        $i = 0;

        while ($i < $length) {
            $char = $path[$i];

            if ($char === '\\' && $i + 1 < $length) {
                foreach ([$delimiter, $wildcard, '\\', '['] as $escapable) {
                    if (substr_compare($path, $escapable, $i + 1, strlen($escapable)) === 0) {
                        $buffer .= $escapable;
                        $literal = true;
                        $i += 1 + strlen($escapable);

                        continue 2;
                    }
                }
            }

            if (substr_compare($path, $delimiter, $i, $dLength) === 0) {
                $segments[] = $this->makeSegment($buffer, $literal, $named, $wildcards);
                $buffer = '';
                $literal = false;
                $named = null;
                $i += $dLength;

                continue;
            }

            if ($wildcards && $char === '[' && $buffer === $wildcard && !$literal && $named === null) {
                $close = self::findClosingBracket($path, $i + 1);

                if ($close !== null) {
                    $content = substr($path, $i + 1, $close - $i - 1);
                    $named = $this->tokenizePath($content, true);
                    $i = $close + 1;

                    continue;
                }
            }

            $buffer .= $char;
            $i++;
        }

        $segments[] = $this->makeSegment($buffer, $literal, $named, $wildcards);

        return $segments;
    }

    /**
     * Build a segment for one delimiter-separated part of a path.
     */
    private function makeSegment(string $buffer, bool $literal, ?array $named, bool $wildcards): string|array
    {
        if ($wildcards && !$literal) {
            if ($buffer === $this->wildcard) {
                return ['t' => 'w', 'k' => $named];
            }

            if ($buffer === $this->wildcard.$this->wildcard) {
                return ['t' => 'd'];
            }
        }

        return $buffer;
    }

    private static function findClosingBracket(string $path, int $start): ?int
    {
        $depth = 1;
        $quote = null;

        for ($j = $start, $length = strlen($path); $j < $length; $j++) {
            $char = $path[$j];

            if ($quote !== null) {
                if ($char === '\\') {
                    $j++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '\\') {
                $j++;
            } elseif ($char === '[') {
                $depth++;
            } elseif ($char === ']' && --$depth === 0) {
                return $j;
            }
        }

        return null;
    }

    /**
     * Render concrete keys as an (escaped) path string.
     */
    protected function renderPath(array $keys): string
    {
        $escape = ['\\' => '\\\\', $this->delimiter => '\\'.$this->delimiter, $this->wildcard => '\\'.$this->wildcard];

        return implode($this->delimiter, array_map(static fn ($key) => strtr((string) $key, $escape), $keys));
    }

    /**
     * Prefer a readable path when it can be resolved to the same concrete keys.
     */
    private function formatConcretePath(array $keys, array $root = [], bool $wildcards = true): string
    {
        if ($keys === []) {
            return '\\@';
        }

        $keys = static::literal($keys);
        $candidate = $wildcards ? $this->renderPath($keys) : implode($this->delimiter, $keys);

        if (!$wildcards && $this->toSegments($candidate, false) !== $keys) {
            $candidate = $this->renderPath($keys);
        }

        if (
            $candidate !== '\\@'
            && !str_starts_with($candidate, self::LITERAL_PATH_PREFIX)
            && $this->toSegments($candidate, $wildcards) === $keys
            && ($keys === [$candidate] || !array_key_exists($candidate, $root))
        ) {
            return $candidate;
        }

        return self::LITERAL_PATH_PREFIX.implode('/', array_map('rawurlencode', $keys));
    }

    // -----------------------------------------------------------------
    // Reading
    // -----------------------------------------------------------------

    /**
     * Read the value at $segments inside $target.
     *
     * Returns static::missing() when the path cannot be resolved. A wildcard
     * returns an array keyed like its source (or by the named-wildcard key);
     * recursive descent returns an array keyed by the full path of each match.
     */
    protected function dataGet(mixed $target, array $segments, int $offset = 0): mixed
    {
        return $this->readPath($target, $segments, $offset, root: is_array($target) ? $target : []);
    }

    /**
     * Read once and report whether at least one concrete path exists.
     */
    private function readMatchingValue(mixed $target, array $segments, WeakMap $iterators): mixed
    {
        $matched = false;
        $value = $this->readPath(
            $target, $segments, 0, root: is_array($target) ? $target : [],
            matched: $matched, iterators: $iterators,
        );

        return $matched ? $value : static::missing();
    }

    /**
     * Carry concrete keys through wildcards so recursive descent can render full paths.
     */
    private function readPath(
        mixed $target,
        array $segments,
        int $offset,
        array $prefix = [],
        array $root = [],
        ?bool &$matched = null,
        ?WeakMap $iterators = null,
    ): mixed {
        $missing = static::missing();

        for ($i = $offset, $count = count($segments); $i < $count; $i++) {
            $segment = $segments[$i];

            if (is_string($segment)) {
                if (is_array($target)) {
                    if (isset($target[$segment]) || array_key_exists($segment, $target)) {
                        $target = $target[$segment];

                        continue;
                    }

                    return $missing;
                }

                $target = $this->readChild($target, $segment, $missing);

                if ($target === $missing) {
                    return $missing;
                }

                continue;
            }

            $iterators ??= new WeakMap;

            if ($segment['t'] === 'd') {
                $result = [];
                $prefix = [...$prefix, ...array_slice($segments, $offset, $i - $offset)];

                foreach ($this->matchPath($target, $segments, $i, $prefix, [], $iterators) as [$keys, $value]) {
                    $result[$this->formatConcretePath($keys, $root)] = $value;
                }

                if ($matched !== null) {
                    $matched = $result !== [];
                }

                return $result === [] ? $missing : $result;
            }

            $children = $this->childrenOf($target, $iterators);

            if ($children === null) {
                return $missing;
            }

            if ($segment['k'] === null && static::isPlainPath(array_slice($segments, $i + 1))) {
                $result = $this->plainWildcard($children, $segments, $i + 1, $count);

                if ($matched !== null) {
                    $matched = $result !== $missing && $result !== [];
                }

                return $result;
            }

            $result = [];
            $prefix = [...$prefix, ...array_slice($segments, $offset, $i - $offset)];

            foreach ($children as $index => $child) {
                $childMatched = $matched === null ? null : false;
                $value = $this->readPath($child, $segments, $i + 1, [...$prefix, $index], $root, $childMatched, $iterators);

                if ($childMatched === true) {
                    $matched = true;
                }

                if ($value === $missing) {
                    continue;
                }

                if ($segment['k'] !== null) {
                    $named = $this->readPath($child, $segment['k'], 0, iterators: $iterators);

                    if ($named !== $missing && (is_scalar($named) || $named instanceof UnitEnum || $named instanceof Stringable)) {
                        $index = static::normalizeKey($named);
                    }
                }

                $result[$index] = $value;
            }

            return $result === [] && $i + 1 < $count ? $missing : $result;
        }

        if ($matched !== null) {
            $matched = true;
        }

        return $target;
    }

    /**
     * Fast route for a plain wildcard followed only by plain keys ('users.*.name').
     */
    private function plainWildcard(array $children, array $segments, int $from, int $count): mixed
    {
        $missing = static::missing();
        $result = [];
        $rest = array_slice($segments, $from);

        if ($rest !== [] && count($rest) <= 2) {
            $a = $rest[0];

            if (count($rest) === 1) {
                foreach ($children as $index => $child) {
                    if (is_array($child) && isset($child[$a])) {
                        $result[$index] = $child[$a];
                    } elseif (($value = $this->dataGet($child, $segments, $from)) !== $missing) {
                        $result[$index] = $value;
                    }
                }
            } else {
                $b = $rest[1];

                foreach ($children as $index => $child) {
                    $branch = is_array($child) ? ($child[$a] ?? null) : null;

                    if (is_array($branch) && isset($branch[$b])) {
                        $result[$index] = $branch[$b];
                    } elseif (($value = $this->dataGet($child, $segments, $from)) !== $missing) {
                        $result[$index] = $value;
                    }
                }
            }

            return $result === [] ? $missing : $result;
        }

        foreach ($children as $index => $value) {
            for ($j = $from; $j < $count; $j++) {
                $key = $segments[$j];

                if (is_array($value)) {
                    if (isset($value[$key]) || array_key_exists($key, $value)) {
                        $value = $value[$key];

                        continue;
                    }

                    $value = $missing;

                    break;
                }

                $value = $this->dataGet($value, $segments, $j);

                break;
            }

            if ($value !== $missing) {
                $result[$index] = $value;
            }
        }

        return $result === [] && $from < $count ? $missing : $result;
    }

    /**
     * The value retrieved from every item, keyed like the items.
     *
     * Same semantics as valueRetriever() (missing paths read as null), but a
     * plain path is resolved in a single loop without per-item callbacks.
     *
     * @return array<array-key, mixed>
     */
    protected function retrieveAll(mixed $by): array
    {
        $result = [];

        if ((is_string($by) || is_int($by) || $by instanceof Path) && static::isPlainPath($segments = $this->pathSegments($by))) {
            $fast = $this->retrieveShallow($segments);

            if ($fast !== null) {
                return $fast;
            }

            $missing = static::missing();

            foreach ($this->items as $itemKey => $item) {
                $value = $item;

                foreach ($segments as $key) {
                    if (is_array($value) && isset($value[$key])) {
                        $value = $value[$key];

                        continue;
                    }

                    $value = $this->dataGet($item, $segments);
                    $value = $value === $missing ? null : $value;

                    break;
                }

                $result[$itemKey] = $value;
            }

            return $result;
        }

        $retrieve = $this->valueRetriever($by);

        foreach ($this->items as $itemKey => $item) {
            $result[$itemKey] = $retrieve($item, $itemKey);
        }

        return $result;
    }

    /**
     * retrieveAll() for plain paths of depth 1-3 using native `??` access -
     * as fast as a hand-written loop.
     *
     * Returns null for deeper paths so the caller can fall back to the full engine.
     */
    private function retrieveShallow(array $segments): ?array
    {
        $depth = count($segments);

        if ($depth > 3) {
            return null;
        }

        $result = [];
        $slow = function (mixed $item) use ($segments): mixed {
            $found = $this->dataGet($item, $segments);

            return $found === static::missing() ? null : $found;
        };

        switch ($depth) {
            case 1:
                [$a] = $segments;

                foreach ($this->items as $key => $item) {
                    $result[$key] = is_array($item) ? ($item[$a] ?? null) : $slow($item);
                }

                break;

            case 2:
                [$a, $b] = $segments;

                foreach ($this->items as $key => $item) {
                    $branch = is_array($item) ? ($item[$a] ?? null) : null;
                    $result[$key] = is_array($branch) ? ($branch[$b] ?? null) : $slow($item);
                }

                break;

            default:
                [$a, $b, $c] = $segments;

                foreach ($this->items as $key => $item) {
                    $branch = is_array($item) ? ($item[$a] ?? null) : null;
                    $branch = is_array($branch) ? ($branch[$b] ?? null) : null;
                    $result[$key] = is_array($branch) ? ($branch[$c] ?? null) : $slow($item);
                }
        }

        return $result;
    }

    /**
     * Read a path from an item, treating a missing path as null (data_get semantics).
     */
    protected function valueAt(mixed $target, string|int|array|null $path): mixed
    {
        if ($path === null) {
            return $target;
        }

        $value = $this->dataGet($target, $this->toSegments($path));

        return $value === static::missing() ? null : $value;
    }

    /**
     * Every concrete match of $segments inside $target.
     *
     * @return list<array{0: list<array-key>, 1: mixed, 2: list<list<array-key>>}>
     *                                                                             [keys relative to $target, value, keys captured by each wildcard/descent]
     */
    protected function dataMatches(mixed $target, array $segments, int $offset = 0, array $prefix = [], array $captures = []): array
    {
        return $this->matchPath($target, $segments, $offset, $prefix, $captures, new WeakMap);
    }

    /**
     * Enumerate concrete matches, sharing iterator contents within an operation.
     */
    private function matchPath(
        mixed $target,
        array $segments,
        int $offset,
        array $prefix,
        array $captures,
        ?WeakMap $iterators = null,
        bool $writing = false,
    ): array {
        if ($offset === count($segments)) {
            return [[$prefix, $target, $captures]];
        }

        $segment = $segments[$offset];

        if (is_string($segment)) {
            $child = $this->readChild($target, $segment, static::missing());

            return $child === static::missing()
                ? []
                : $this->matchPath($child, $segments, $offset + 1, [...$prefix, $segment], $captures, $iterators, $writing);
        }

        $matches = [];

        if ($segment['t'] === 'd') {
            foreach ($this->descendants($target, iterators: $iterators) as [$keys, $node]) {
                array_push($matches, ...$this->matchPath(
                    $node,
                    $segments,
                    $offset + 1,
                    [...$prefix, ...$keys],
                    [...$captures, $keys],
                    $iterators,
                    $writing,
                ));
            }

            return $matches;
        }

        if ($writing && $target instanceof Traversable && !$target instanceof ArrayAccess) {
            throw new ItemNotFoundException('The path selects a read-only iterator.');
        }

        foreach ($this->childrenOf($target, $iterators) ?? [] as $key => $child) {
            array_push($matches, ...$this->matchPath(
                $child,
                $segments,
                $offset + 1,
                [...$prefix, $key],
                [...$captures, [$key]],
                $iterators,
                $writing,
            ));
        }

        return $matches;
    }

    /**
     * $target and every node below it, with keys relative to $target.
     *
     * @return list<array{0: list<array-key>, 1: mixed}>
     */
    private function descendants(mixed $target, array $keys = [], array $ancestors = [], ?WeakMap $iterators = null): array
    {
        $nodes = [[$keys, $target]];

        if (is_object($target)) {
            $id = spl_object_id($target);

            if (isset($ancestors[$id])) {
                return [];
            }

            $ancestors[$id] = true;
        }

        if (is_array($target) || is_object($target)) {
            foreach ($this->childrenOf($target, $iterators) ?? [] as $key => $child) {
                array_push($nodes, ...$this->descendants($child, [...$keys, $key], $ancestors, $iterators));
            }
        }

        return $nodes;
    }

    /**
     * Find the concrete destinations of a missing path before evaluating its default.
     */
    private function missingPathDestinations(array $segments, WeakMap $iterators): array
    {
        $lastWildcard = null;

        foreach ($segments as $offset => $segment) {
            if (is_array($segment)) {
                if ($segment['t'] === 'd') {
                    throw new ItemNotFoundException('Recursive descent cannot create a missing path.');
                }

                $lastWildcard = $offset;
            }
        }

        if ($lastWildcard === null) {
            return [$segments];
        }

        $end = $lastWildcard + 1;
        $prefix = array_slice($segments, 0, $end);
        $suffix = array_slice($segments, $end);
        $matches = $this->matchPath($this->items, $prefix, 0, [], [], $iterators, writing: true);

        if ($matches === []) {
            throw new ItemNotFoundException('The path has no writable matches.');
        }

        return array_map(static fn ($match) => [...static::literal($match[0]), ...$suffix], $matches);
    }

    /**
     * Determine whether $segments resolve inside $target (null values count as present).
     *
     * A wildcard matches when at least one child resolves.
     */
    protected function dataHas(mixed $target, array $segments, int $offset = 0): bool
    {
        $missing = static::missing();

        for ($i = $offset, $count = count($segments); $i < $count; $i++) {
            $segment = $segments[$i];

            if (is_string($segment)) {
                $target = $this->readChild($target, $segment, $missing);

                if ($target === $missing) {
                    return false;
                }

                continue;
            }

            if ($segment['t'] === 'd') {
                return $this->dataMatches($target, $segments, $i) !== [];
            }

            foreach ($this->childrenOf($target) ?? [] as $child) {
                if ($this->dataHas($child, $segments, $i + 1)) {
                    return true;
                }
            }

            return false;
        }

        return true;
    }

    // -----------------------------------------------------------------
    // Writing
    // -----------------------------------------------------------------

    /**
     * Write $value at $segments inside $target, creating intermediate arrays.
     *
     * - $overwrite false only fills keys that do not exist yet
     * - $cloneObjects true clones objects along the write path, so a copied
     *   array can be modified without touching objects it shares with the original
     * - recursive descent only writes to paths that already exist
     */
    protected function dataSet(
        mixed &$target,
        array $segments,
        mixed $value,
        bool $overwrite = true,
        bool $cloneObjects = false,
        int $offset = 0,
    ): void {
        if (!isset($segments[$offset])) {
            throw new InvalidArgumentException('Cannot write to an empty path.');
        }

        $segment = $segments[$offset];

        if (
            (is_array($segment) && $segment['t'] === 'd')
            || ($offset === 0 && array_any($segments, static fn ($part) => is_array($part) && $part['t'] === 'd'))
        ) {
            if ($overwrite) {
                $this->dataSetMatches($target, $segments, $value, $cloneObjects, $offset);
            }

            return;
        }

        if (is_object($target) && $cloneObjects) {
            $target = clone $target;
        }

        if ($target instanceof self) {
            $this->dataSet($target->items, $segments, $value, $overwrite, $cloneObjects, $offset);

            return;
        }

        $last = $offset === count($segments) - 1;

        if (is_array($segment)) {
            if (!is_array($target) && !is_object($target)) {
                $target = [];
            }

            foreach (array_keys($this->childrenOf($target) ?? []) as $key) {
                if ($last) {
                    if ($overwrite) {
                        $this->writeChild($target, $key, $value, $cloneObjects);
                    }

                    continue;
                }

                if (is_array($target)) {
                    if ($cloneObjects) {
                        self::detachArrayReference($target, $key);
                    }

                    $this->dataSet($target[$key], $segments, $value, $overwrite, $cloneObjects, $offset + 1);

                    continue;
                }

                $child = $this->readChild($target, (string) $key, null);

                if (
                    !$overwrite
                    && !is_object($child)
                    && $this->isReadonlyProperty($target, $key)
                    && !$this->hasMissingWrite($child, $segments, $offset + 1)
                ) {
                    continue;
                }

                $throughReadonly = $this->writesThroughReadonly($target, $key, $child, $cloneObjects);
                $this->dataSet($child, $segments, $value, $overwrite, $cloneObjects, $offset + 1);

                if (!$throughReadonly) {
                    $this->writeChild($target, $key, $child, $cloneObjects);
                }
            }

            return;
        }

        if (!is_array($target) && !is_object($target)) {
            $target = [];
        }

        if (is_array($target)) {
            $exists = array_key_exists($segment, $target);

            if ($last) {
                if ($overwrite || !$exists) {
                    if ($exists && $cloneObjects) {
                        self::detachArrayReference($target, $segment);
                    }

                    $target[$segment] = $value;
                }

                return;
            }

            if (!$exists) {
                $target[$segment] = [];
            } elseif ($cloneObjects) {
                self::detachArrayReference($target, $segment);
            }

            $this->dataSet($target[$segment], $segments, $value, $overwrite, $cloneObjects, $offset + 1);

            return;
        }

        $missing = static::missing();
        $child = $this->readChild($target, $segment, $missing);

        if ($last) {
            if ($overwrite || $child === $missing) {
                $this->writeChild($target, $segment, $value, $cloneObjects);
            }

            return;
        }

        if (
            !$overwrite
            && (!is_object($child) || $child === $missing)
            && $this->isReadonlyProperty($target, $segment)
            && !$this->hasMissingWrite($child, $segments, $offset + 1)
        ) {
            return;
        }

        $throughReadonly = $this->writesThroughReadonly($target, $segment, $child, $cloneObjects);

        if ($child === $missing) {
            $child = [];
        }

        $this->dataSet($child, $segments, $value, $overwrite, $cloneObjects, $offset + 1);

        if (!$throughReadonly) {
            $this->writeChild($target, $segment, $child, $cloneObjects);
        }
    }

    /**
     * Snapshot the matches before writing and replace only the outermost ones.
     */
    private function dataSetMatches(mixed &$target, array $segments, mixed $value, bool $cloneObjects, int $offset): void
    {
        // A path made entirely of descent selectors matches the root itself.
        if (array_all(array_slice($segments, $offset), static fn ($segment) => is_array($segment) && $segment['t'] === 'd')) {
            $this->replacePathRoot($target, $value);

            return;
        }

        $paths = [];

        foreach ($this->dataMatches($target, $segments, $offset) as [$keys]) {
            $path = static::literal($keys);
            $paths[serialize($path)] = $path;
        }

        foreach ($paths as $path) {
            for ($length = count($path) - 1; $length > 0; $length--) {
                if (isset($paths[serialize(array_slice($path, 0, $length))])) {
                    continue 2;
                }
            }

            $this->dataSet($target, $path, $value, true, $cloneObjects);
        }
    }

    private function replacePathRoot(mixed &$target, mixed $value): void
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('Replacing the collection root requires an array.');
        }

        $target = $value;
    }

    /**
     * Check whether overwrite: false would need to insert under a readonly value.
     */
    private function hasMissingWrite(mixed $target, array $segments, int $offset): bool
    {
        $segment = $segments[$offset];
        $last = $offset === count($segments) - 1;

        if (is_string($segment)) {
            $missing = static::missing();
            $child = $this->readChild($target, $segment, $missing);

            return $last ? $child === $missing : $this->hasMissingWrite($child, $segments, $offset + 1);
        }

        if ($last) {
            return false;
        }

        foreach ($this->childrenOf($target) ?? [] as $child) {
            if ($this->hasMissingWrite($child, $segments, $offset + 1)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Remove the value at $segments inside $target.
     *
     * A trailing wildcard empties the matched level.
     */
    protected function dataForget(mixed &$target, array $segments, bool $cloneObjects = false, int $offset = 0): void
    {
        if (!is_array($target) && !is_object($target)) {
            return;
        }

        if (is_object($target) && $cloneObjects) {
            $target = clone $target;
        }

        if ($target instanceof self) {
            $this->dataForget($target->items, $segments, $cloneObjects, $offset);

            return;
        }

        $segment = $segments[$offset];
        $last = $offset === count($segments) - 1;

        if (is_array($segment)) {
            if ($segment['t'] === 'd') {
                foreach (array_reverse($this->dataMatches($target, $segments, $offset)) as [$keys]) {
                    if ($keys !== []) {
                        $this->dataForget($target, static::literal($keys), $cloneObjects);
                    }
                }

                return;
            }

            foreach (array_keys($this->childrenOf($target) ?? []) as $key) {
                if ($last) {
                    $this->unsetChild($target, $key);

                    continue;
                }

                if (is_array($target)) {
                    if ($cloneObjects) {
                        self::detachArrayReference($target, $key);
                    }

                    $this->dataForget($target[$key], $segments, $cloneObjects, $offset + 1);

                    continue;
                }

                $child = $this->readChild($target, (string) $key, null);

                if ($this->isReadonlyProperty($target, $key) && !$this->dataHas($child, $segments, $offset + 1)) {
                    continue;
                }

                $throughReadonly = $this->writesThroughReadonly($target, $key, $child, $cloneObjects);
                $this->dataForget($child, $segments, $cloneObjects, $offset + 1);

                if (!$throughReadonly) {
                    $this->writeChild($target, $key, $child, $cloneObjects);
                }
            }

            return;
        }

        $missing = static::missing();
        $child = $this->readChild($target, $segment, $missing);

        if ($child === $missing) {
            return;
        }

        if ($last) {
            $this->unsetChild($target, $segment);

            return;
        }

        if (is_array($target)) {
            if ($cloneObjects) {
                self::detachArrayReference($target, $segment);
            }

            $this->dataForget($target[$segment], $segments, $cloneObjects, $offset + 1);

            return;
        }

        if (is_array($child) || is_object($child)) {
            if ($this->isReadonlyProperty($target, $segment) && !$this->dataHas($child, $segments, $offset + 1)) {
                return;
            }

            $throughReadonly = $this->writesThroughReadonly($target, $segment, $child, $cloneObjects);
            $this->dataForget($child, $segments, $cloneObjects, $offset + 1);

            if (!$throughReadonly) {
                $this->writeChild($target, $segment, $child, $cloneObjects);
            }
        }
    }

    /**
     * Replace every existing value at $segments with $callback($value).
     *
     * Missing paths are left untouched; wildcards apply the callback per match.
     */
    protected function dataTransform(
        mixed &$target,
        array $segments,
        Closure $callback,
        bool $cloneObjects = false,
        int $offset = 0,
    ): void {
        if ($offset === count($segments)) {
            $target = $callback($target);

            return;
        }

        if (!is_array($target) && !is_object($target)) {
            return;
        }

        if (is_object($target) && $cloneObjects) {
            $target = clone $target;
        }

        if ($target instanceof self) {
            $this->dataTransform($target->items, $segments, $callback, $cloneObjects, $offset);

            return;
        }

        $segment = $segments[$offset];

        if (is_array($segment)) {
            if ($segment['t'] === 'd') {
                foreach ($this->dataMatches($target, $segments, $offset) as [$keys]) {
                    $this->dataTransform($target, static::literal($keys), $callback, $cloneObjects);
                }

                return;
            }

            foreach (array_keys($this->childrenOf($target) ?? []) as $key) {
                if (is_array($target)) {
                    if ($cloneObjects) {
                        self::detachArrayReference($target, $key);
                    }

                    $this->dataTransform($target[$key], $segments, $callback, $cloneObjects, $offset + 1);

                    continue;
                }

                $child = $this->readChild($target, (string) $key, null);
                if ($this->isReadonlyProperty($target, $key) && !$this->dataHas($child, $segments, $offset + 1)) {
                    continue;
                }

                $throughReadonly = $this->writesThroughReadonly(
                    $target, $key, $child, $cloneObjects || $offset + 1 === count($segments),
                );
                $this->dataTransform($child, $segments, $callback, $cloneObjects, $offset + 1);

                if (!$throughReadonly) {
                    $this->writeChild($target, $key, $child, $cloneObjects);
                }
            }

            return;
        }

        if (is_array($target)) {
            if (array_key_exists($segment, $target)) {
                if ($cloneObjects) {
                    self::detachArrayReference($target, $segment);
                }

                $this->dataTransform($target[$segment], $segments, $callback, $cloneObjects, $offset + 1);
            }

            return;
        }

        $missing = static::missing();
        $child = $this->readChild($target, $segment, $missing);

        if ($child === $missing) {
            return;
        }

        if ($this->isReadonlyProperty($target, $segment) && !$this->dataHas($child, $segments, $offset + 1)) {
            return;
        }

        $throughReadonly = $this->writesThroughReadonly(
            $target, $segment, $child, $cloneObjects || $offset + 1 === count($segments),
        );
        $this->dataTransform($child, $segments, $callback, $cloneObjects, $offset + 1);

        if (!$throughReadonly) {
            $this->writeChild($target, $segment, $child, $cloneObjects);
        }
    }

    /**
     * Extract the sub-structure at $segments as nested arrays.
     *
     * pick(['user' => ['name' => 'A', 'age' => 3]], 'user.name') -> ['user' => ['name' => 'A']]
     */
    protected function dataPick(mixed $target, array $segments, int $offset = 0): mixed
    {
        $missing = static::missing();
        $count = count($segments);

        if ($offset === $count) {
            return $target;
        }

        $segment = $segments[$offset];

        if (is_array($segment)) {
            if ($segment['t'] === 'd') {
                $result = [];

                foreach ($this->dataMatches($target, $segments, $offset) as [$keys, $value]) {
                    if ($keys === []) {
                        return $value;
                    }

                    $picked = [];
                    $this->dataSet($picked, static::literal($keys), $value);
                    $result = array_replace_recursive($result, $picked);
                }

                return $result === [] ? $missing : $result;
            }

            $children = $this->childrenOf($target);

            if ($children === null) {
                return $missing;
            }

            $result = [];

            foreach ($children as $key => $child) {
                $picked = $this->dataPick($child, $segments, $offset + 1);

                if ($picked !== $missing) {
                    $result[$key] = $picked;
                }
            }

            return $result === [] && $offset + 1 < $count ? $missing : $result;
        }

        $child = $this->readChild($target, $segment, $missing);

        if ($child === $missing) {
            return $missing;
        }

        $picked = $this->dataPick($child, $segments, $offset + 1);

        return $picked === $missing ? $missing : [$segment => $picked];
    }

    // -----------------------------------------------------------------
    // Low-level access
    // -----------------------------------------------------------------

    /**
     * Read a direct child of an array, collection, ArrayAccess or plain object.
     */
    private function readChild(mixed $target, string $key, mixed $missing): mixed
    {
        if (is_array($target)) {
            return array_key_exists($key, $target) ? $target[$key] : $missing;
        }

        if ($target instanceof self) {
            return array_key_exists($key, $target->items) ? $target->items[$key] : $missing;
        }

        if ($target instanceof ArrayAccess) {
            return $target->offsetExists($key) ? $target->offsetGet($key) : $missing;
        }

        if (is_object($target)) {
            if (isset($target->{$key})) {
                return $target->{$key};
            }

            return array_key_exists($key, get_object_vars($target)) ? $target->{$key} : $missing;
        }

        return $missing;
    }

    private function writeChild(mixed &$target, string|int $key, mixed $value, bool $cloneObjects): void
    {
        if (is_array($target)) {
            $target[$key] = $value;
        } elseif ($target instanceof self) {
            $target->items[$key] = $value;
        } elseif ($target instanceof ArrayAccess) {
            $target->offsetSet($key, $value);
        } elseif (is_object($target)) {
            if ($cloneObjects) {
                $properties = get_object_vars($target);

                if (array_key_exists($key, $properties) && self::arrayReference($properties, $key) !== null) {
                    unset($target->{$key});
                }
            }

            $target->{$key} = $value;
        }
    }

    private static function detachArrayReference(array &$target, string|int $key): void
    {
        if (self::arrayReference($target, $key) !== null) {
            $target = array_replace($target, [$key => $target[$key]]);
        }
    }

    private static function arrayReference(array $target, string|int $key): ?ReflectionReference
    {
        // ReflectionReference does not coerce numeric string keys like array access does.
        return ReflectionReference::fromArrayElement($target, array_key_first([$key => null]));
    }

    private function isReadonlyProperty(mixed $target, string|int $key): bool
    {
        $key = (string) $key;

        return is_object($target)
            && !$target instanceof ArrayAccess
            && property_exists($target, $key)
            && new ReflectionProperty($target, $key)->isReadOnly();
    }

    /**
     * Whether an initialized readonly property can be traversed without replacing it.
     */
    private function writesThroughReadonly(mixed $target, string|int $key, mixed $child, bool $replacing): bool
    {
        if (!$this->isReadonlyProperty($target, $key)) {
            return false;
        }

        if ($replacing || !is_object($child) || $child === static::missing()) {
            throw new Error(sprintf('Cannot modify readonly property %s::$%s', get_debug_type($target), $key));
        }

        return true;
    }

    private function assertWritablePath(array $segments): void
    {
        $target = $this->items;
        $missing = static::missing();
        $last = count($segments) - 1;

        foreach ($segments as $offset => $key) {
            $child = $this->readChild($target, $key, $missing);
            $this->writesThroughReadonly($target, $key, $child, $offset === $last);

            if ($child === $missing) {
                if ($target instanceof Traversable && !$target instanceof ArrayAccess) {
                    throw new ItemNotFoundException('The path selects a read-only iterator.');
                }

                return;
            }

            $target = $child;
        }
    }

    private function unsetChild(mixed &$target, string|int $key): void
    {
        if (is_array($target)) {
            unset($target[$key]);
        } elseif ($target instanceof self) {
            unset($target->items[$key]);
        } elseif ($target instanceof ArrayAccess) {
            $target->offsetUnset($key);
        } elseif (is_object($target)) {
            unset($target->{$key});
        }
    }

    /**
     * Children iterated by a wildcard, or null when $target cannot be iterated.
     */
    private function childrenOf(mixed $target, ?WeakMap $iterators = null): ?array
    {
        return match (true) {
            is_array($target) => $target,
            $target instanceof self => $target->items,
            $target instanceof Traversable => $iterators === null
                ? iterator_to_array($target)
                : ($iterators[$target] ??= iterator_to_array($target)),
            is_object($target) => get_object_vars($target),
            default => null,
        };
    }

    /**
     * Concrete keys as literal segments.
     *
     * @param  list<array-key>  $keys
     * @return list<string>
     */
    protected static function literal(array $keys): array
    {
        return array_map('strval', $keys);
    }

    // -----------------------------------------------------------------
    // Callbacks & comparison
    // -----------------------------------------------------------------

    /**
     * Determine whether a value should be called rather than compared or used as a path.
     *
     * Strings are never treated as callables, so 'count' or 'date' stay paths/values.
     */
    protected function useAsCallable(mixed $value): bool
    {
        return !is_string($value) && is_callable($value);
    }

    /**
     * Limit the arguments passed to built-in PHP functions.
     *
     * Collections call callbacks with ($value, $key); built-ins such as
     * strtoupper(...) or intval(...) would fail or misbehave with the extra key.
     * They receive only their required arguments (at least one). User-defined
     * callables are returned untouched.
     */
    protected static function adaptCallback(callable $callback): callable
    {
        if (!$callback instanceof Closure && !is_string($callback) && !is_array($callback)) {
            return $callback;
        }

        try {
            $reflection = new ReflectionFunction(Closure::fromCallable($callback));
        } catch (ReflectionException) {
            return $callback;
        }

        if (!$reflection->isInternal() || $reflection->isVariadic()) {
            return $callback;
        }

        $arity = max(1, $reflection->getNumberOfRequiredParameters());

        return static fn (mixed ...$args) => $callback(...array_slice($args, 0, $arity));
    }

    /**
     * Build a callback that retrieves a value from an item.
     *
     * - callable  -> used as-is (built-ins get only the value)
     * - null      -> returns the item itself
     * - path      -> returns the value at the path, null when missing
     *
     * Plain paths get a fast route for arrays; everything else falls back
     * to the full path engine.
     */
    protected function valueRetriever(mixed $value): callable
    {
        if ($this->useAsCallable($value)) {
            return static::adaptCallback($value);
        }

        if ($value === null) {
            return static fn ($item) => $item;
        }

        $segments = $this->pathSegments($value);
        $missing = static::missing();

        $slow = function ($item) use ($segments, $missing) {
            $found = $this->dataGet($item, $segments);

            return $found === $missing ? null : $found;
        };

        if (!static::isPlainPath($segments)) {
            return $slow;
        }

        if (count($segments) === 1) {
            $key = $segments[0];

            return static fn ($item) => is_array($item) && isset($item[$key]) ? $item[$key] : $slow($item);
        }

        return static function ($item) use ($segments, $slow) {
            $target = $item;

            foreach ($segments as $key) {
                if (!is_array($target) || !isset($target[$key])) {
                    return $slow($item);
                }

                $target = $target[$key];
            }

            return $target;
        };
    }

    /**
     * Build a predicate: callables are used as-is, any other value is compared strictly.
     */
    protected function equalityPredicate(mixed $value): callable
    {
        return $this->useAsCallable($value)
            ? static::adaptCallback($value)
            : static fn ($item) => $item === $value;
    }

    /**
     * Build a predicate from where()-style arguments.
     *
     *   (callable)                -> the callable
     *   (path)                    -> value at path is truthy
     *   (path, value)             -> value at path == value
     *   (path, operator, value)   -> value at path <operator> value
     *
     * Missing paths read as null, exactly like Laravel's data_get().
     *
     * @throws InvalidArgumentException on an unsupported operator
     */
    protected function operatorForWhere(mixed $key, mixed $operator = null, mixed $value = null): callable
    {
        if ($this->useAsCallable($key)) {
            return static::adaptCallback($key);
        }

        $argc = func_num_args();

        if ($argc === 1) {
            $value = true;
            $operator = '=';
        } elseif ($argc === 2) {
            $value = $operator;
            $operator = '=';
        }

        $operator = static::assertOperator($operator);
        $retrieve = $this->valueRetriever($key);

        return static fn ($item) => static::compareValues($retrieve($item), $operator, $value);
    }

    /**
     * Supported comparison operators.
     */
    private const array OPERATORS = [
        '=' => true, '==' => true, '===' => true, '!=' => true, '<>' => true, '!==' => true,
        '<' => true, '>' => true, '<=' => true, '>=' => true, '<=>' => true,
    ];

    /**
     * @throws InvalidArgumentException on an unsupported operator
     */
    protected static function assertOperator(mixed $operator): string
    {
        if (!is_string($operator) || !isset(self::OPERATORS[$operator])) {
            throw new InvalidArgumentException(sprintf(
                'Unsupported operator [%s]. Supported: = == === != <> !== < > <= >= <=>.',
                is_scalar($operator) ? (string) $operator : get_debug_type($operator),
            ));
        }

        return $operator;
    }

    /**
     * Compare two values with an operator, Laravel-style: an object only
     * equals another object or a string (through __toString()).
     */
    protected static function compareValues(mixed $retrieved, string $operator, mixed $value): bool
    {
        if (is_object($retrieved) !== is_object($value)) {
            $stringy = (is_string($retrieved) || $retrieved instanceof Stringable)
                && (is_string($value) || $value instanceof Stringable);

            if (!$stringy) {
                return $operator === '!=' || $operator === '<>' || $operator === '!==';
            }
        }

        return match ($operator) {
            '=', '==' => $retrieved == $value,
            '!=', '<>' => $retrieved != $value,
            '<' => $retrieved < $value,
            '>' => $retrieved > $value,
            '<=' => $retrieved <= $value,
            '>=' => $retrieved >= $value,
            '===' => $retrieved === $value,
            '!==' => $retrieved !== $value,
            '<=>' => (bool) ($retrieved <=> $value),
            default => throw new InvalidArgumentException("Unsupported operator [{$operator}]."),
        };
    }

    /**
     * Convert a value into a valid array key.
     *
     * null -> '', bool -> 0/1, enums -> value/name, Stringable -> string,
     * fractional floats -> string, arrays/objects -> JSON.
     */
    protected static function normalizeKey(mixed $key): int|string
    {
        return match (true) {
            is_int($key), is_string($key) => $key,
            $key === null => '',
            is_bool($key) => (int) $key,
            is_float($key) => is_finite($key) && floor($key) === $key && abs($key) < PHP_INT_MAX
                ? (int) $key
                : (string) $key,
            $key instanceof BackedEnum => $key->value,
            $key instanceof UnitEnum => $key->name,
            $key instanceof Stringable => (string) $key,
            default => json_encode(
                $key,
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR,
            ) ?: get_debug_type($key),
        };
    }
}
