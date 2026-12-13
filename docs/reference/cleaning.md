# Cleaning reference

[All methods](../methods.md) · [Guide](../transforming.md) · [Running examples](../getting-started.md#running-examples)

## compact()

**Collection** · Returns new collection · Since 2.1.0

Remove only top-level nulls. Keys and all other values survive, including false, zero and empty strings.

```text
compact(): static
```

```php
return collection(['a' => null, 'b' => [null, 0], 'c' => false])->compact()->all();
// => ['b' => [null, 0], 'c' => false]
```

### Retain an empty branch

```php
return collection(['a' => ['x' => null]])->compact()->all();
// => ['a' => ['x' => null]]
```

See also · [LazyCollection.compact()](streams.md#compact) · [Collection.compactRecursive()](cleaning.md#compactrecursive) · [Collection.filter()](filtering.md#filter)

## compactRecursive()

**Collection** · Returns new collection · Since 2.1.0

Remove nulls inside nested arrays and collections too. Numeric gaps and newly empty containers remain.

```text
compactRecursive(): static
```

```php
return collection(['a' => null, 'b' => [null, 0], 'c' => false])->compactRecursive()->all();
// => ['b' => [1 => 0], 'c' => false]
```

### Retain an empty branch

```php
return collection(['a' => ['x' => null]])->compactRecursive()->all();
// => ['a' => []]
```

See also · [LazyCollection.compactRecursive()](streams.md#compactrecursive) · [Collection.compact()](cleaning.md#compact) · [Collection.filter()](filtering.md#filter)

## defaults()

**Collection** · Returns new collection · Since 2.1.0

Fill missing literal keys, including integer keys.

```text
defaults(iterable $defaults): static
```

```php
return collection(['ui' => ['theme' => null]])->defaults(['ui' => ['theme' => 'dark', 'size' => 2]])->all();
// => ['ui' => ['theme' => null]]
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->defaults(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => 2]]
```

See also · [LazyCollection.defaults()](streams.md#defaults) · [Collection.union()](combining.md#union) · [Collection.defaultsRecursive()](cleaning.md#defaultsrecursive)

## defaultsRecursive()

**Collection** · Returns new collection · Since 2.1.0

Fill gaps in nested arrays and collections. Existing scalar values, including explicit nulls, win over defaults.

```text
defaultsRecursive(iterable $defaults): static
```

```php
return collection(['ui' => ['theme' => null]])->defaultsRecursive(['ui' => ['theme' => 'dark', 'size' => 2]])->all();
// => ['ui' => ['theme' => null, 'size' => 2]]
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->defaultsRecursive(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => 2, 'color' => 'blue']]
```

See also · [LazyCollection.defaultsRecursive()](streams.md#defaultsrecursive) · [Collection.union()](combining.md#union) · [Collection.defaults()](cleaning.md#defaults)

## expand()

**Collection** · Returns new collection · Since 2.1.0

Emit one copy of each row per child at a single path.

Set `preserveEmpty: true` to keep a parent with no children. Only a single child path can be expanded.

```text
expand(Path|array|string|int $path, bool $preserveEmpty = false): static
```

```php
return collection([['id' => 7, 'tags' => ['a', 'b']]])->expand('tags')->all();
// => [['id' => 7, 'tags' => 'a'], ['id' => 7, 'tags' => 'b']]
```

### Keep rows without children

```php
return collection([['id' => 2, 'tags' => []]])->expand('tags', preserveEmpty: true)->all();
// => [['id' => 2, 'tags' => []]]
```

See also · [LazyCollection.expand()](streams.md#expand) · [Collection.flatMap()](mapping.md#flatmap)

## redact()

**Collection** · Returns new collection · Since 2.1.0

Replace existing matches on a copy. The replacement is always a literal.

```text
redact(Path|array|string|int $paths, mixed $replacement = '[REDACTED]'): static
```

```php
return collection(['user' => ['token' => 'abc']])->redact(['user.token'])->all();
// => ['user' => ['token' => '[REDACTED]']]
```

### Use a custom replacement across nested records

```php
return collection(['users' => [['token' => 'abc']]])->redact(['users.*.token'], '***')->all();
// => ['users' => [['token' => '***']]]
```

See also · [Collection.matchPaths()](reading.md#matchpaths) · [Collection.get()](reading.md#get)

## mapKeysRecursive()

**Collection** · Returns new collection · Since 2.1.0

Transform keys at every nested level. The callback receives the key before the value. Avoid producing duplicate keys.

```text
mapKeysRecursive(callable $callback): static
```

```php
return collection(['A' => ['B' => 1]])->mapKeysRecursive(strtolower(...))->all();
// => ['a' => ['b' => 1]]
```

### Build keys from names and values

```php
return collection(['x' => 2])->mapKeysRecursive(fn ($key, $value) => $key.$value)->all();
// => ['x2' => 2]
```

See also · [Collection.mapKeys()](mapping.md#mapkeys)

## diffPaths()

**Collection** · Since 2.1.0

Compare nested snapshots by path. Inspect added and removed values separately from changes with old and new values.

```text
diffPaths(iterable $other): array
```

```php
return collection(['x' => 1])->diffPaths(['x' => 2, 'y' => 3]);
// => ['added' => ['y' => 3], 'removed' => [], 'changed' => ['x' => ['old' => 1, 'new' => 2]]]
```

### Distinguish a removed null from a newly added null

```php
return collection(['old' => null])->diffPaths(['new' => null]);
// => ['added' => ['new' => null], 'removed' => ['old' => null], 'changed' => []]
```

See also · [Collection.diffAssoc()](comparisons.md#diffassoc)
