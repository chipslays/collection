# Structure reference

[All methods](../methods.md) · [Guide](../transforming.md) · [Running examples](../getting-started.md#running-examples)

## flatten()

**Collection** · Returns new collection

Flatten nested arrays/collections into a list, `$depth` levels deep.

```text
flatten(int|float $depth = INF): static
```

```php
return collection([[1, [2]], [3]])->flatten(1)->all();
// => [1, [2], 3]
```

### Remove all levels of nesting

```php
return collection(['items' => [[1], [2, 3]]])->flatten()->all();
// => [1, 2, 3]
```

See also · [Collection.flatMap()](mapping.md#flatmap) · [Collection.collapse()](structure.md#collapse)

## collapse()

**Collection** · Returns new collection

Merge every nested array/collection into one list (array_merge semantics). Other values are dropped.

```text
collapse(): static
```

```php
return collection([['a' => 1], ['b' => 2]])->collapse()->all();
// => ['a' => 1, 'b' => 2]
```

### Compare repeated numeric keys

```php
return collection([[1], [2]])->collapse()->all();
// => [1, 2]
```

See also · [LazyCollection.collapse()](streams.md#collapse) · [Collection.flatMap()](mapping.md#flatmap) · [Collection.flatten()](structure.md#flatten)

## collapseWithKeys()

**Collection** · Returns new collection

Like collapse(), but keys are preserved (array_replace semantics).

```text
collapseWithKeys(): static
```

```php
return collection([['a' => 1], ['b' => 2]])->collapseWithKeys()->all();
// => ['a' => 1, 'b' => 2]
```

### Compare repeated numeric keys

```php
return collection([[1], [2]])->collapseWithKeys()->all();
// => [2]
```

See also · [Collection.collapse()](structure.md#collapse)

## dot()

**Collection** · Returns new collection

Flatten nested arrays into delimiter-joined keys. Empty arrays are kept.

```text
dot(string $prefix = ''): static
```

```php
return collection(['user' => ['id' => 7]])->dot()->all();
// => ['user.id' => 7]
```

### Prefix every flattened key

```php
return collection(['name' => 'Ada'])->dot('user.')->all();
// => ['user..name' => 'Ada']
```

See also · [Collection.undot()](structure.md#undot)

## undot()

**Collection** · Returns new collection

Expand delimiter-joined keys into nested arrays (inverse of dot()). The wildcard has no special meaning here. Escaped delimiters stay literal.

```text
undot(): static
```

```php
return collection(['user.id' => 7])->undot()->all();
// => ['user' => ['id' => 7]]
```

### Combine sibling fields

```php
return collection(['a.x' => 1, 'a.y' => 2])->undot()->all();
// => ['a' => ['x' => 1, 'y' => 2]]
```

See also · [Collection.dot()](structure.md#dot)

## flip()

**Collection** · Returns new collection

Swap keys and values.

```text
flip(): static
```

```php
return collection(['red' => 1, 'blue' => 2])->flip()->all();
// => [1 => 'red', 2 => 'blue']
```

### Resolve a repeated value

```php
return collection(['a' => 1, 'b' => 1])->flip()->all();
// => [1 => 'b']
```

See also · [Collection.mapWithKeys()](mapping.md#mapwithkeys)

## transpose()

**Collection** · Returns new collection

Rows become columns. Missing cells are null.

```text
transpose(): static
```

```php
return collection([[1, 2], [3]])->transpose()->all();
// => [[1, 3], [2, null]]
```

### Read columns from a rectangular matrix

```php
return collection([[1, 2], [3, 4]])->transpose()->toArray();
// => [[1, 3], [2, 4]]
```

See also · [Collection.zip()](combining.md#zip)

## pad()

**Collection** · Returns new collection

Pad to `$size` with `$value` (negative size pads at the start).

```text
pad(int $size, mixed $value = NULL): static
```

```php
return collection([1])->pad(-3, 0)->all();
// => [0, 0, 1]
```

### Pad the end with nulls

```php
return collection([1])->pad(3, null)->all();
// => [1, null, null]
```

See also · [Collection.multiply()](structure.md#multiply)

## multiply()

**Collection** · Returns new collection

Repeat all values `$multiplier` times.

```text
multiply(int $multiplier): static
```

```php
return collection(['a', 'b'])->multiply(2)->all();
// => ['a', 'b', 'a', 'b']
```

### Repeat a keyed value

```php
return collection(['code' => 'a'])->multiply(2)->all();
// => ['a', 'a']
```

See also · [Collection.pad()](structure.md#pad)

## toTree()

**Collection** · Returns new collection

Build a tree from a flat list linked by id / parent id. Roots are items whose parent is missing or equals `$rootId`. Items whose parent does not exist are dropped, or become roots with `$orphansAsRoots`. Cycles are cut. Objects are cloned before children are attached.

```text
toTree(string|int $idKey = 'id', string|int $parentKey = 'parent_id', string|int $childrenKey = 'children', mixed $rootId = NULL, bool $orphansAsRoots = false): static
```

```php
return collection([['id' => 1], ['id' => 2, 'parent_id' => 1]])->toTree()->all();
// => [['id' => 1, 'children' => [['id' => 2, 'parent_id' => 1, 'children' => []]]]]
```

### Keep children whose parent is absent

```php
return collection([['id' => 3, 'parent_id' => 1]])->toTree(orphansAsRoots: true)->all();
// => [['id' => 3, 'parent_id' => 1, 'children' => []]]
```

See also · [Collection.groupBy()](grouping.md#groupby)
