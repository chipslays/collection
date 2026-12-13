# Combine lists and relate records

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Combining](reference/combining.md) · [Joins](reference/joins.md) · [Set comparisons](reference/comparisons.md)

## Resolve conflicts

```php
return collection(['a' => [1], 4 => 'x'])->merge(['a' => [2], 4 => 'y'])->all();
// => ['a' => [2], 0 => 'x', 1 => 'y']
```

String keys on the right replace earlier ones in `merge`. Numeric values append and reindex. `replace` uses incoming keys including integers. `union` and `defaults` keep the left value for a shared key. Recursive merge can turn conflicting scalar values into a list.

## Match rows by identity

```php
$orders = collection([['buyer' => 1], ['buyer' => 2]]);
return $orders->leftJoinBy([['id' => 1, 'name' => 'Ada']], 'buyer', 'id')
    ->map(fn ($pair) => $pair['right']['name'] ?? 'Unknown')->all();
// => ['Ada', 'Unknown']
```

| Operation | Output |
|---|---|
| `joinBy` | One pair per match |
| `leftJoinBy` | Also one pair with a null right side for each unmatched left row |
| `semiJoinBy` | Each matching left row once |
| `antiJoinBy` | Each unmatched left row once |

Omit the right key when both sides use the same path. A repeated key on both sides can multiply the number of pairs.

## Compare snapshots

```php
$before = collection(['profile' => ['name' => 'Ann'], 'age' => 21]);
return $before->diffPaths(['profile' => ['name' => 'Ana']]);
// => ['added' => [], 'removed' => ['age' => 21], 'changed' => ['profile.name' => ['old' => 'Ann', 'new' => 'Ana']]]
```

Use `diff` to compare values, `diffKeys` for key presence and `diffAssoc` to compare key-value pairs. The corresponding intersection operations keep matches. Use `diffPaths` for a nested change report.

## Pair by position

```php
return collection([1, 2])->zip(['a', 'b'])->all();
// => [[1, 'a'], [2, 'b']]
```

Use `combine` to pair a key list with values, `zip` for parallel sequences and `crossJoin` for every combination. Check the product of list sizes before generating a Cartesian product.


## Quick reference

- <a id="merge" name="merge"></a>[merge()](reference/combining.md#merge)
- <a id="mergerecursive" name="mergerecursive"></a>[mergeRecursive()](reference/combining.md#mergerecursive)
- <a id="replace--replacerecursive" name="replace--replacerecursive"></a>[replace()](reference/combining.md#replace) · [replaceRecursive()](reference/combining.md#replacerecursive)
- <a id="concat" name="concat"></a>[concat()](reference/combining.md#concat)
- <a id="union" name="union"></a>[union()](reference/combining.md#union)
- <a id="defaults--defaultsrecursive" name="defaults--defaultsrecursive"></a>[defaults()](reference/cleaning.md#defaults) · [defaultsRecursive()](reference/cleaning.md#defaultsrecursive)
- <a id="combine" name="combine"></a>[combine()](reference/combining.md#combine)
- <a id="diff" name="diff"></a>[diff()](reference/comparisons.md#diff)
- <a id="intersect" name="intersect"></a>[intersect()](reference/comparisons.md#intersect)
- <a id="symmetricdiff" name="symmetricdiff"></a>[symmetricDiff()](reference/comparisons.md#symmetricdiff)
- <a id="zip--unzip" name="zip--unzip"></a>[zip()](reference/combining.md#zip) · [unzip()](reference/combining.md#unzip)
- <a id="joinby" name="joinby"></a>[joinBy()](reference/joins.md#joinby)
- <a id="leftjoinby" name="leftjoinby"></a>[leftJoinBy()](reference/joins.md#leftjoinby)
- <a id="semijoinby--antijoinby" name="semijoinby--antijoinby"></a>[semiJoinBy()](reference/joins.md#semijoinby) · [antiJoinBy()](reference/joins.md#antijoinby)
- <a id="crossjoin" name="crossjoin"></a>[crossJoin()](reference/combining.md#crossjoin)
- <a id="multiply" name="multiply"></a>[multiply()](reference/structure.md#multiply)
