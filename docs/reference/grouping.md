# Grouping reference

[All methods](../methods.md) · [Guide](../sorting-grouping.md) · [Running examples](../getting-started.md#running-examples)

## groupBy()

**Collection** · Returns new collection

Group items by a path, a callback, or several levels. When the group value is an array the item joins every group in it.

The result contains collections. Pass `preserveKeys: true` to retain original item keys inside each group.

```text
groupBy(mixed $groupBy, bool $preserveKeys = false): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->groupBy(fn ($u) => strlen($u['name']))->all();
// => [3 => [['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']]]
```

### Keep original keys inside each group

```php
return collection([9 => ['role' => 'editor']])->groupBy('role', preserveKeys: true)->toArray();
// => ['editor' => [9 => ['role' => 'editor']]]
```

### Group by two levels

```php
return collection([['team' => 'red', 'role' => 'admin']])->groupBy(['team', 'role'])->toArray();
// => ['red' => ['admin' => [['team' => 'red', 'role' => 'admin']]]]
```

### Assign one row to multiple groups

```php
return collection([['tags' => ['A', 'B']]])->groupBy('tags')->keys()->all();
// => ['A', 'B']
```

See also · [Collection.mapToGroups()](mapping.md#maptogroups) · [Collection.mapToDictionary()](mapping.md#maptodictionary)

## keyBy()

**Collection** · Returns new collection

Key items by a path or callback (later items win on duplicates).

Use `keyByOrFail()` on eager input when a duplicate is an error.

```text
keyBy(mixed $keyBy): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->keyBy('id')->all();
// => [1 => ['id' => 1, 'name' => 'Zoe'], 2 => ['id' => 2, 'name' => 'Ada']]
```

### Compute a normalized index key

```php
return collection([['id' => 'x']])->keyBy(fn ($row) => strtoupper($row['id']))->all();
// => ['X' => ['id' => 'x']]
```

See also · [LazyCollection.keyBy()](streams.md#keyby) · [Collection.keyByOrFail()](grouping.md#keybyorfail) · [Collection.mapBy()](grouping.md#mapby) · [Collection.groupBy()](grouping.md#groupby)

## keyByOrFail()

**Collection** · Returns new collection · Since 2.1.0

Build a unique index. Keys must be strings or integers. A duplicate after PHP key conversion or an invalid key raises `InvalidArgumentException`.

```text
keyByOrFail(mixed $keyBy): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->keyByOrFail('id')->all();
// => [1 => ['id' => 1, 'name' => 'Zoe'], 2 => ['id' => 2, 'name' => 'Ada']]
```

### Compute a normalized index key

```php
return collection([['id' => 'x']])->keyByOrFail(fn ($row) => strtoupper($row['id']))->all();
// => ['X' => ['id' => 'x']]
```

See also · [Collection.keyBy()](grouping.md#keyby) · [Collection.mapBy()](grouping.md#mapby) · [Collection.groupBy()](grouping.md#groupby)

## mapBy()

**Collection** · Returns new collection

Alias for keyBy().

```text
mapBy(mixed $key): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->mapBy('id')->all();
// => [1 => ['id' => 1, 'name' => 'Zoe'], 2 => ['id' => 2, 'name' => 'Ada']]
```

### Compute a normalized index key

```php
return collection([['id' => 'x']])->mapBy(fn ($row) => strtoupper($row['id']))->all();
// => ['X' => ['id' => 'x']]
```

See also · [Collection.keyBy()](grouping.md#keyby) · [Collection.keyByOrFail()](grouping.md#keybyorfail) · [Collection.groupBy()](grouping.md#groupby)

## unique()

**Collection** · Returns new collection

Remove duplicates (keys preserved. First occurrence wins). Without `$key` and non-strict, array_unique() with `$flags` is used.

```text
unique(mixed $key = NULL, bool $strict = false, int $flags = 0): static
```

```php
return collection([1, '1', 1])->unique()->all();
// => [1]
```

### Compare identities inside rows

```php
return collection([['id' => 1], ['id' => '1'], ['id' => 1]])->unique('id')->all();
// => [['id' => 1]]
```

See also · [LazyCollection.unique()](streams.md#unique) · [Collection.uniqueStrict()](grouping.md#uniquestrict) · [Collection.duplicates()](grouping.md#duplicates) · [Collection.duplicatesStrict()](grouping.md#duplicatesstrict)

## uniqueStrict()

**Collection** · Returns new collection

unique() with strict comparison.

The first occurrence wins. Later items with the same typed identity are skipped.

```text
uniqueStrict(mixed $key = NULL): static
```

```php
return collection([1, '1', 1])->uniqueStrict()->all();
// => [1, '1']
```

### Compare identities inside rows

```php
return collection([['id' => 1], ['id' => '1'], ['id' => 1]])->uniqueStrict('id')->all();
// => [['id' => 1], ['id' => '1']]
```

See also · [LazyCollection.uniqueStrict()](streams.md#uniquestrict) · [Collection.unique()](grouping.md#unique) · [Collection.duplicates()](grouping.md#duplicates) · [Collection.duplicatesStrict()](grouping.md#duplicatesstrict)

## duplicates()

**Collection** · Returns new collection

Values that repeat an earlier value (keyed like the source). With a path or callback the retrieved values are returned, like Laravel.

```text
duplicates(mixed $callback = NULL, bool $strict = false): static
```

```php
return collection([1, '1', 1])->duplicates()->all();
// => [1 => '1', 2 => 1]
```

### Compare identities inside rows

```php
return collection([['id' => 1], ['id' => '1'], ['id' => 1]])->duplicates('id')->all();
// => [1 => '1', 2 => 1]
```

See also · [Collection.unique()](grouping.md#unique) · [Collection.uniqueStrict()](grouping.md#uniquestrict) · [Collection.duplicatesStrict()](grouping.md#duplicatesstrict)

## duplicatesStrict()

**Collection** · Returns new collection

duplicates() with strict comparison.

```text
duplicatesStrict(mixed $callback = NULL): static
```

```php
return collection([1, '1', 1])->duplicatesStrict()->all();
// => [2 => 1]
```

### Compare identities inside rows

```php
return collection([['id' => 1], ['id' => '1'], ['id' => 1]])->duplicatesStrict('id')->all();
// => [2 => 1]
```

See also · [Collection.unique()](grouping.md#unique) · [Collection.uniqueStrict()](grouping.md#uniquestrict) · [Collection.duplicates()](grouping.md#duplicates)

## countBy()

**Collection** · Returns new collection

Count items per value, per path value, or per callback result. Keys are normalised: null -> '', true/false -> 1/0, enums -> their value.

```text
countBy(mixed $countBy = NULL): static
```

```php
return collection(['a', 'b', 'a'])->countBy()->all();
// => ['a' => 2, 'b' => 1]
```

### Count computed categories

```php
return collection(['a', 'ab', 'b'])->countBy(fn ($s) => strlen($s))->all();
// => [1 => 2, 2 => 1]
```

See also · [Collection.mode()](aggregates.md#mode)

## pivot()

**Collection** · Returns new collection · Since 2.1.0

Build a sparse row/column table. Count records by default, sum a selected value, or reduce each cell with a callback receiving its collection.

```text
pivot(mixed $row, mixed $column, mixed $value = NULL, ?callable $aggregate = NULL): static
```

```php
return collection([['day' => 'Mon', 'sku' => 'A', 'qty' => 2]])->pivot('day', 'sku', 'qty')->all();
// => ['Mon' => ['A' => 2]]
```

### Count records instead of summing a measure

```php
return collection([['city' => 'A', 'day' => 1], ['city' => 'A', 'day' => 1]])->pivot('city', 'day')->all();
// => ['A' => [1 => 2]]
```

See also · [Collection.groupBy()](grouping.md#groupby)
