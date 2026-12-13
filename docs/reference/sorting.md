# Sorting reference

[All methods](../methods.md) · [Guide](../sorting-grouping.md) · [Running examples](../getting-started.md#running-examples)

## sort()

**Collection** · Returns new collection

Sort values with a comparator, or with native flags.

```text
sort(callable|int|null $callback = NULL): static
```

```php
return collection([3, 1, 2])->sort()->all();
// => [1 => 1, 2 => 2, 0 => 3]
```

### Provide an explicit comparator

```php
return collection(['xx', 'a'])->sort(fn ($a, $b) => strlen($a) <=> strlen($b))->all();
// => [1 => 'a', 0 => 'xx']
```

See also · [Collection.sortDesc()](sorting.md#sortdesc) · [Collection.sortBy()](sorting.md#sortby) · [Collection.sortByDesc()](sorting.md#sortbydesc)

## sortDesc()

**Collection** · Returns new collection

Sort values in descending order with native flags or a comparator.

```text
sortDesc(callable|int $options = 0): static
```

```php
return collection([3, 1, 2])->sortDesc()->all();
// => [0 => 3, 2 => 2, 1 => 1]
```

### Sort numeric strings by value

```php
return collection(['2', '10'])->sortDesc(SORT_NUMERIC)->all();
// => [1 => '10', 0 => '2']
```

See also · [Collection.reverse()](slicing.md#reverse)

## sortBy()

**Collection** · Returns new collection

Order by a field, computed value or list of criteria. Use `['price' => 'desc', 'name']` for a tie-breaker. Missing fields sort as null.

```text
sortBy(mixed $callback, int $options = 0, bool $descending = false): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->sortBy('name')->all();
// => [1 => ['id' => 2, 'name' => 'Ada'], 0 => ['id' => 1, 'name' => 'Zoe']]
```

### Compute the sort value

```php
return collection(['bb', 'a'])->sortBy(fn ($s) => strlen($s))->all();
// => [1 => 'a', 0 => 'bb']
```

See also · [Collection.sort()](sorting.md#sort) · [Collection.sortDesc()](sorting.md#sortdesc) · [Collection.sortByDesc()](sorting.md#sortbydesc)

## sortByDesc()

**Collection** · Returns new collection

Sort by a path, a callback, or several criteria in descending order.

```text
sortByDesc(mixed $callback, int $options = 0): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->sortByDesc('name')->all();
// => [['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']]
```

### Compute the sort value

```php
return collection(['bb', 'a'])->sortByDesc(fn ($s) => strlen($s))->all();
// => ['bb', 'a']
```

See also · [Collection.sort()](sorting.md#sort) · [Collection.sortDesc()](sorting.md#sortdesc) · [Collection.sortBy()](sorting.md#sortby)

## sortKeys()

**Collection** · Returns new collection

Sort keys with native flags.

```text
sortKeys(int $options = 0, bool $descending = false): static
```

```php
return collection(['b' => 1, 'a' => 2])->sortKeys()->all();
// => ['a' => 2, 'b' => 1]
```

### Compare numeric suffixes naturally

```php
return collection(['p10' => 1, 'p2' => 2])->sortKeys(SORT_NATURAL)->all();
// => ['p2' => 2, 'p10' => 1]
```

See also · [Collection.sortKeysDesc()](sorting.md#sortkeysdesc) · [Collection.sortKeysUsing()](sorting.md#sortkeysusing) · [Collection.ksort()](sorting.md#ksort)

## sortKeysDesc()

**Collection** · Returns new collection

Sort keys in descending order.

```text
sortKeysDesc(int $options = 0): static
```

```php
return collection(['b' => 1, 'a' => 2])->sortKeysDesc()->all();
// => ['b' => 1, 'a' => 2]
```

### Compare numeric suffixes naturally

```php
return collection(['p10' => 1, 'p2' => 2])->sortKeysDesc(SORT_NATURAL)->all();
// => ['p10' => 1, 'p2' => 2]
```

See also · [Collection.sortKeys()](sorting.md#sortkeys) · [Collection.sortKeysUsing()](sorting.md#sortkeysusing) · [Collection.ksort()](sorting.md#ksort)

## sortKeysUsing()

**Collection** · Returns new collection

Sort keys with a comparator.

```text
sortKeysUsing(callable $callback): static
```

```php
return collection(['b' => 1, 'A' => 2])->sortKeysUsing('strcasecmp')->all();
// => ['A' => 2, 'b' => 1]
```

### Reverse the order of keys

```php
return collection(['a' => 1, 'z' => 2])->sortKeysUsing(fn ($a, $b) => $b <=> $a)->all();
// => ['z' => 2, 'a' => 1]
```

See also · [Collection.sortKeys()](sorting.md#sortkeys) · [Collection.sortKeysDesc()](sorting.md#sortkeysdesc) · [Collection.ksort()](sorting.md#ksort)

## ksort()

**Collection** · Returns new collection

Sort keys with a comparator or native flags (shorthand for sortKeys()/sortKeysUsing()).

```text
ksort(callable|int|null $callback = NULL): static
```

```php
return collection(['b' => 1, 'a' => 2])->ksort()->all();
// => ['a' => 2, 'b' => 1]
```

### Compare numeric suffixes naturally

```php
return collection(['p10' => 1, 'p2' => 2])->ksort(SORT_NATURAL)->all();
// => ['p2' => 2, 'p10' => 1]
```

See also · [Collection.sortKeys()](sorting.md#sortkeys) · [Collection.sortKeysDesc()](sorting.md#sortkeysdesc) · [Collection.sortKeysUsing()](sorting.md#sortkeysusing)
