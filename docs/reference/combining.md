# Combining reference

[All methods](../methods.md) · [Guide](../combining.md) · [Running examples](../getting-started.md#running-examples)

## merge()

**Collection** · Returns new collection

array_merge() with the given items: string keys overwrite, integer keys append.

```text
merge(mixed $items): static
```

```php
return collection(['a' => [1], 4 => 'x'])->merge(['a' => [2], 4 => 'y'])->all();
// => ['a' => [2], 0 => 'x', 1 => 'y']
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->merge(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => 1, 'color' => 'blue']]
```

See also · [Collection.mergeRecursive()](combining.md#mergerecursive) · [Collection.replace()](combining.md#replace) · [Collection.replaceRecursive()](combining.md#replacerecursive)

## mergeRecursive()

**Collection** · Returns new collection

array_merge_recursive() with the given items.

```text
mergeRecursive(mixed $items): static
```

```php
return collection(['a' => [1], 4 => 'x'])->mergeRecursive(['a' => [2], 4 => 'y'])->all();
// => ['a' => [1, 2], 0 => 'x', 1 => 'y']
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->mergeRecursive(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => [2, 1], 'color' => 'blue']]
```

See also · [Collection.merge()](combining.md#merge) · [Collection.replace()](combining.md#replace) · [Collection.replaceRecursive()](combining.md#replacerecursive)

## replace()

**Collection** · Returns new collection

array_replace() with the given items (integer keys are significant).

```text
replace(mixed $items): static
```

```php
return collection(['a' => [1], 4 => 'x'])->replace(['a' => [2], 4 => 'y'])->all();
// => ['a' => [2], 4 => 'y']
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->replace(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => 1, 'color' => 'blue']]
```

See also · [Collection.merge()](combining.md#merge) · [Collection.mergeRecursive()](combining.md#mergerecursive) · [Collection.replaceRecursive()](combining.md#replacerecursive)

## replaceRecursive()

**Collection** · Returns new collection

array_replace_recursive() with the given items.

```text
replaceRecursive(mixed $items): static
```

```php
return collection(['a' => [1], 4 => 'x'])->replaceRecursive(['a' => [2], 4 => 'y'])->all();
// => ['a' => [2], 4 => 'y']
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->replaceRecursive(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => 1, 'color' => 'blue']]
```

See also · [Collection.merge()](combining.md#merge) · [Collection.mergeRecursive()](combining.md#mergerecursive) · [Collection.replace()](combining.md#replace)

## concat()

**Collection** · Returns new collection

Append every value of `$source` (its keys are ignored).

```text
concat(iterable $source): static
```

```php
return collection([1])->concat(['b' => 2])->all();
// => [1, 2]
```

### Keep the original named fields

```php
return collection(['name' => 'Ada'])->concat(['name' => 'Zoe'])->all();
// => ['name' => 'Ada', 0 => 'Zoe']
```

See also · [Collection.merge()](combining.md#merge) · [Collection.zip()](combining.md#zip)

## union()

**Collection** · Returns new collection

Add keys that are missing here (`$this` + `$items`).

```text
union(mixed $items): static
```

```php
return collection(['a' => [1], 4 => 'x'])->union(['a' => [2], 4 => 'y'])->all();
// => ['a' => [1], 4 => 'x']
```

### Resolve competing nested settings

```php
return collection(['ui' => ['size' => 2]])
    ->union(['ui' => ['size' => 1, 'color' => 'blue']])->all();
// => ['ui' => ['size' => 2]]
```

See also · [Collection.defaults()](cleaning.md#defaults) · [Collection.defaultsRecursive()](cleaning.md#defaultsrecursive)

## combine()

**Collection** · Returns new collection

Use the values of this collection as keys for `$values`.

```text
combine(mixed $values): static
```

```php
return collection(['id', 'name'])->combine([7, 'Ada'])->all();
// => ['id' => 7, 'name' => 'Ada']
```

### Use the last occurrence of a repeated key

```php
return collection(['a', 'a'])->combine([1, 2])->all();
// => ['a' => 2]
```

See also · [Collection.zip()](combining.md#zip) · [Collection.unzip()](combining.md#unzip) · [Collection.crossJoin()](combining.md#crossjoin)

## crossJoin()

**Collection** · Returns new collection

Cartesian product with the given lists.

```text
crossJoin(mixed ...$lists): static
```

```php
return collection(['S', 'L'])->crossJoin(['red', 'blue'])->all();
// => [['S', 'red'], ['S', 'blue'], ['L', 'red'], ['L', 'blue']]
```

### Add a third dimension

```php
return collection(['S'])->crossJoin(['red', 'blue'], [1])->all();
// => [['S', 'red', 1], ['S', 'blue', 1]]
```

See also · [Collection.combine()](combining.md#combine) · [Collection.zip()](combining.md#zip) · [Collection.unzip()](combining.md#unzip)

## zip()

**Collection** · Returns new collection

Zip with other lists: a collection of collections holding the i-th values. Shorter lists are padded with null.

Use `combine()` when the first list should supply the keys.

```text
zip(mixed ...$items): static
```

```php
return collection([1, 2])->zip(['a', 'b'])->all();
// => [[1, 'a'], [2, 'b']]
```

### Handle unequal lengths

```php
return collection([1, 2])->zip(['A'])->toArray();
// => [[1, 'A'], [2, null]]
```

See also · [Collection.concat()](combining.md#concat) · [Collection.merge()](combining.md#merge)

## unzip()

**Collection**

Split tuples into collections of i-th values (inverse of zip()).

```text
unzip(): array
```

```php
return collection([[1, 'a'], [2, 'b']])->unzip();
// => [[1, 2], ['a', 'b']]
```

### Unpack three parallel columns

```php
return collection([[1, 2, 3], [4, 5, 6]])->unzip();
// => [[1, 4], [2, 5], [3, 6]]
```

See also · [Collection.combine()](combining.md#combine) · [Collection.zip()](combining.md#zip) · [Collection.crossJoin()](combining.md#crossjoin)
