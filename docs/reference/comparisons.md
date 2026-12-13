# Comparisons reference

[All methods](../methods.md) · [Guide](../combining.md) · [Running examples](../getting-started.md#running-examples)

## diff()

**Collection** · Returns new collection

Items whose values are not in `$items` (string comparison, like array_diff()).

```text
diff(mixed $items): static
```

```php
return collection([1, 2])->diff([2, 3])->all();
// => [1]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->diff(['new' => 1])->all();
// => []
```

See also · [Collection.intersect()](comparisons.md#intersect) · [Collection.symmetricDiff()](comparisons.md#symmetricdiff)

## diffUsing()

**Collection** · Returns new collection

Items not in `$items`, compared by `$callback`(`$a`, `$b`) returning 0 for equal.

```text
diffUsing(mixed $items, callable $callback): static
```

```php
return collection(['A', 'b'])->diffUsing(['a'], 'strcasecmp')->all();
// => [1 => 'b']
```

### Compare absolute values

```php
return collection([-2, 3])->diffUsing([2], fn ($a, $b) => abs($a) <=> abs($b))->all();
// => [1 => 3]
```

See also · [Collection.intersectUsing()](comparisons.md#intersectusing) · [Collection.diffAssocUsing()](comparisons.md#diffassocusing) · [Collection.intersectAssocUsing()](comparisons.md#intersectassocusing) · [Collection.diffKeysUsing()](comparisons.md#diffkeysusing)

## diffAssoc()

**Collection** · Returns new collection

Items whose key/value pair is not in `$items`.

```text
diffAssoc(mixed $items): static
```

```php
return collection(['a' => 1, 'b' => 2])->diffAssoc(['a' => 3, 'b' => 2])->all();
// => ['a' => 1]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->diffAssoc(['new' => 1])->all();
// => ['old' => 1]
```

See also · [Collection.intersectAssoc()](comparisons.md#intersectassoc) · [Collection.diffKeys()](comparisons.md#diffkeys) · [Collection.intersectByKeys()](comparisons.md#intersectbykeys)

## diffAssocUsing()

**Collection** · Returns new collection

Items whose key/value pair is not in `$items`, comparing keys with `$callback`.

```text
diffAssocUsing(mixed $items, callable $callback): static
```

```php
return collection(['A' => 1, 'b' => 2])->diffAssocUsing(['a' => 1], 'strcasecmp')->all();
// => ['b' => 2]
```

### Compare keys without leading underscores

```php
return collection(['_id' => 1])->diffAssocUsing(['id' => 1], fn ($a, $b) => ltrim($a, '_') <=> ltrim($b, '_'))->all();
// => []
```

See also · [Collection.diffUsing()](comparisons.md#diffusing) · [Collection.intersectUsing()](comparisons.md#intersectusing) · [Collection.intersectAssocUsing()](comparisons.md#intersectassocusing) · [Collection.diffKeysUsing()](comparisons.md#diffkeysusing)

## diffKeys()

**Collection** · Returns new collection

Items whose keys are not in `$items`.

```text
diffKeys(mixed $items): static
```

```php
return collection(['a' => 1, 'b' => 2])->diffKeys(['a' => 9])->all();
// => ['b' => 2]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->diffKeys(['new' => 1])->all();
// => ['old' => 1]
```

See also · [Collection.diffAssoc()](comparisons.md#diffassoc) · [Collection.intersectAssoc()](comparisons.md#intersectassoc) · [Collection.intersectByKeys()](comparisons.md#intersectbykeys)

## diffKeysUsing()

**Collection** · Returns new collection

Items whose keys are not in `$items`, comparing keys with `$callback`.

```text
diffKeysUsing(mixed $items, callable $callback): static
```

```php
return collection(['A' => 1, 'b' => 2])->diffKeysUsing(['a' => 1], 'strcasecmp')->all();
// => ['b' => 2]
```

### Compare keys without leading underscores

```php
return collection(['_id' => 1])->diffKeysUsing(['id' => 1], fn ($a, $b) => ltrim($a, '_') <=> ltrim($b, '_'))->all();
// => []
```

See also · [Collection.diffUsing()](comparisons.md#diffusing) · [Collection.intersectUsing()](comparisons.md#intersectusing) · [Collection.diffAssocUsing()](comparisons.md#diffassocusing) · [Collection.intersectAssocUsing()](comparisons.md#intersectassocusing)

## intersect()

**Collection** · Returns new collection

Items whose values are also in `$items`.

```text
intersect(mixed $items): static
```

```php
return collection([1, 2])->intersect([2, 3])->all();
// => [1 => 2]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->intersect(['new' => 1])->all();
// => ['old' => 1]
```

See also · [Collection.diff()](comparisons.md#diff) · [Collection.symmetricDiff()](comparisons.md#symmetricdiff)

## intersectUsing()

**Collection** · Returns new collection

Items also in `$items`, compared by `$callback`(`$a`, `$b`) returning 0 for equal.

```text
intersectUsing(mixed $items, callable $callback): static
```

```php
return collection(['A', 'b'])->intersectUsing(['a'], 'strcasecmp')->all();
// => ['A']
```

### Compare absolute values

```php
return collection([-2, 3])->intersectUsing([2], fn ($a, $b) => abs($a) <=> abs($b))->all();
// => [-2]
```

See also · [Collection.diffUsing()](comparisons.md#diffusing) · [Collection.diffAssocUsing()](comparisons.md#diffassocusing) · [Collection.intersectAssocUsing()](comparisons.md#intersectassocusing) · [Collection.diffKeysUsing()](comparisons.md#diffkeysusing)

## intersectAssoc()

**Collection** · Returns new collection

Items whose key/value pair is also in `$items`.

```text
intersectAssoc(mixed $items): static
```

```php
return collection(['a' => 1, 'b' => 2])->intersectAssoc(['a' => 3, 'b' => 2])->all();
// => ['b' => 2]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->intersectAssoc(['new' => 1])->all();
// => []
```

See also · [Collection.diffAssoc()](comparisons.md#diffassoc) · [Collection.diffKeys()](comparisons.md#diffkeys) · [Collection.intersectByKeys()](comparisons.md#intersectbykeys)

## intersectAssocUsing()

**Collection** · Returns new collection

Items whose key/value pair is also in `$items`, comparing keys with `$callback`.

```text
intersectAssocUsing(mixed $items, callable $callback): static
```

```php
return collection(['A' => 1, 'b' => 2])->intersectAssocUsing(['a' => 1], 'strcasecmp')->all();
// => ['A' => 1]
```

### Compare keys without leading underscores

```php
return collection(['_id' => 1])->intersectAssocUsing(['id' => 1], fn ($a, $b) => ltrim($a, '_') <=> ltrim($b, '_'))->all();
// => ['_id' => 1]
```

See also · [Collection.diffUsing()](comparisons.md#diffusing) · [Collection.intersectUsing()](comparisons.md#intersectusing) · [Collection.diffAssocUsing()](comparisons.md#diffassocusing) · [Collection.diffKeysUsing()](comparisons.md#diffkeysusing)

## intersectByKeys()

**Collection** · Returns new collection

Items whose keys are also in `$items`.

```text
intersectByKeys(mixed $items): static
```

```php
return collection(['a' => 1, 'b' => 2])->intersectByKeys(['a' => 3, 'b' => 2])->all();
// => ['a' => 1, 'b' => 2]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->intersectByKeys(['new' => 1])->all();
// => []
```

See also · [Collection.diffAssoc()](comparisons.md#diffassoc) · [Collection.intersectAssoc()](comparisons.md#intersectassoc) · [Collection.diffKeys()](comparisons.md#diffkeys)

## symmetricDiff()

**Collection** · Returns new collection

Values present in exactly one of the two collections (re-indexed).

```text
symmetricDiff(mixed $items): static
```

```php
return collection([1, 2])->symmetricDiff([2, 3])->all();
// => [1, 3]
```

### Compare identical values under different keys

```php
return collection(['old' => 1])->symmetricDiff(['new' => 1])->all();
// => []
```

See also · [Collection.diff()](comparisons.md#diff) · [Collection.intersect()](comparisons.md#intersect)
