# Combining Collections

[👈 Documentation](README.md)

Every method accepts arrays, collections and any iterable, and returns a new collection.

[merge](#merge) · [mergeRecursive](#mergerecursive) · [replace / replaceRecursive](#replace--replacerecursive) · [concat](#concat) · [union](#union) · [defaults / defaultsRecursive](#defaults--defaultsrecursive) · [combine](#combine) · [diff…](#diff) · [intersect…](#intersect) · [symmetricDiff](#symmetricdiff) · [zip / unzip](#zip--unzip) · [joinBy](#joinby) · [leftJoinBy](#leftjoinby) · [semiJoinBy / antiJoinBy](#semijoinby--antijoinby) · [crossJoin](#crossjoin) · [multiply](#multiply)

---

### merge()

`array_merge()`: string keys overwrite, integer keys are appended.

```php
$defaults->merge($options);
```

### mergeRecursive()

`array_merge_recursive()`.

### replace / replaceRecursive

`array_replace()` / `array_replace_recursive()` - integer keys are significant.

```php
$config->replaceRecursive(['db' => ['host' => 'replica']]);
```

### concat()

Appends every value of the source, ignoring its keys.

### union()

`$this + $items`: adds keys that are missing here.

### defaults / defaultsRecursive

New in 2.1.0. `defaults($defaults)` is the shallow union of the current data and an iterable of fallback values. `defaultsRecursive()` descends when both values are arrays or collections. Existing values win, including `null`, `false` and `0`. Keys are literal, integer keys retain their indexes and missing keys are appended in fallback order.

```php
$config = collection(['db' => ['port' => null], 'debug' => false]);
$base = ['db' => ['host' => 'localhost', 'port' => 3306], 'debug' => true];

$config->defaults($base)->all();
// ['db' => ['port' => null], 'debug' => false]

$config->defaultsRecursive($base)->all();
// ['db' => ['port' => null, 'host' => 'localhost'], 'debug' => false]

$config->compactRecursive()->defaultsRecursive($base)->get('db.port'); // 3306
```

Both methods return a new collection. A subtree present only in the defaults is inserted as supplied. Ordinary objects are treated as values.

### combine()

The values of this collection become keys for `$values`:

```php
Collection::make(['name', 'age'])->combine(['Alice', 30]);  // ['name' => 'Alice', 'age' => 30]
```

### diff

Keys are preserved. Each method wraps the matching PHP function:

| Method | PHP function |
|---|---|
| `diff($items)` | `array_diff` |
| `diffUsing($items, $callback)` | `array_udiff` |
| `diffAssoc($items)` | `array_diff_assoc` |
| `diffAssocUsing($items, $callback)` | `array_diff_uassoc` |
| `diffKeys($items)` | `array_diff_key` |
| `diffKeysUsing($items, $callback)` | `array_diff_ukey` |

```php
Collection::make([1, 2, 3, 4])->diff([2, 4]);  // [0 => 1, 2 => 3]
$objects->diffUsing($other, fn($a, $b) => $a->id <=> $b->id);
```

### intersect

| Method | PHP function |
|---|---|
| `intersect($items)` | `array_intersect` |
| `intersectUsing($items, $callback)` | `array_uintersect` |
| `intersectAssoc($items)` | `array_intersect_assoc` |
| `intersectAssocUsing($items, $callback)` | `array_intersect_uassoc` |
| `intersectByKeys($items)` | `array_intersect_key` |

### symmetricDiff()

Values present in exactly one of the two collections (re-indexed):

```php
$before->symmetricDiff($after);  // added + removed values
```

### zip / unzip

```php
Collection::make([1, 2])->zip(['a', 'b'])->toArray();  // [[1, 'a'], [2, 'b']]

[$ids, $names] = Collection::make([[1, 'a'], [2, 'b']])->unzip();
```

`zip()` returns a collection of collections; shorter lists are padded with `null`.

### joinBy()

```php
joinBy(iterable $items, mixed $leftKey, mixed $rightKey = null): static
```

Inner join returning a list of `['left' => $leftItem, 'right' => $rightItem]` pairs. Each selector can be a string path, a [literal `Path`](paths.md#literal-path-objects), a list of literal segments, or a callback `fn($item, $key)`. Omit `$rightKey` to use the same selector on both sides.

```php
$users = Collection::make([['id' => 7, 'name' => 'Alice']]);
$orders = [['user' => ['id' => 7], 'total' => 25]];

$users->joinBy($orders, 'id', 'user.id')->all();
// [['left' => ['id' => 7, 'name' => 'Alice'], 'right' => $orders[0]]]
```

Integer and string keys compare strictly, so `7` and `'7'` are distinct. Rows with missing or `null` keys are skipped. Other key types throw `InvalidArgumentException`. Duplicate keys produce every matching pair in left input order, then in right input order for each left row.

### leftJoinBy()

```php
$orders->leftJoinBy($users, 'user_id', 'id');
```

Uses the strict key rules and pair shape of `joinBy()`. Every unmatched left row produces one pair with `right` set to null. This includes missing and null keys. If a custom selector can match a literal null row on the right, wrap the right rows first to distinguish that case.

### semiJoinBy / antiJoinBy

```php
$orders->semiJoinBy($users, 'user_id', 'id'); // orders with a matching user
$orders->antiJoinBy($users, 'user_id', 'id'); // orders without one
```

Keep matching or unmatched left rows with their original keys and order. Duplicate right keys never multiply the output. Only right keys are indexed. Like `joinBy()`, all variants accept callbacks or paths and default the right selector to the left selector.

### crossJoin()

```php
Collection::make([1, 2])->crossJoin(['a', 'b']);
// [[1, 'a'], [1, 'b'], [2, 'a'], [2, 'b']]
```

### multiply()

`Collection::make([1, 2])->multiply(3)` 👉 `[1, 2, 1, 2, 1, 2]`.
