# Mapping reference

[All methods](../methods.md) · [Guide](../transforming.md) · [Running examples](../getting-started.md#running-examples)

## map()

**Collection** · Returns new collection

Map every item with `$callback`(`$item`, `$key`), keys preserved. Built-in functions receive only the value: map('trim') is safe.

```text
map(callable $callback): static
```

```php
return collection([3 => 2])->map(fn ($n, $key) => $n * $key)->all();
// => [3 => 6]
```

### Pass a built-in function

```php
return collection(['a' => ' Ada '])->map(trim(...))->all();
// => ['a' => 'Ada']
```

### Transform nested fields without losing source keys

```php
return collection([5 => ['qty' => 2, 'price' => 4]])
    ->map(fn ($row) => $row['qty'] * $row['price'])->all();
// => [5 => 8]
```

See also · [LazyCollection.map()](streams.md#map) · [Collection.transform()](writing.md#transform) · [Collection.each()](mapping.md#each)

## mapWithKeys()

**Collection** · Returns new collection

Map to [key => value] pairs returned by the callback.

```text
mapWithKeys(callable $callback): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->mapWithKeys(fn ($u) => [$u['id'] => $u['name']])->all();
// => [1 => 'Zoe', 2 => 'Ada']
```

### Produce more than one field per row

```php
return collection([['id' => 7]])->mapWithKeys(fn ($row) => ['id' => $row['id'], 'active' => true])->all();
// => ['id' => 7, 'active' => true]
```

See also · [Collection.map()](mapping.md#map) · [Collection.mapKeys()](mapping.md#mapkeys)

## mapToDictionary()

**Collection** · Returns new collection

Group values by the single [key => value] pair each callback returns (plain arrays).

```text
mapToDictionary(callable $callback): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->mapToDictionary(fn ($u) => [strlen($u['name']) => $u['id']])->all();
// => [3 => [1, 2]]
```

### Group the source keys by value

```php
return collection(['x' => 2, 'y' => 2])->mapToDictionary(fn ($v, $k) => [$v => $k])->toArray();
// => [2 => ['x', 'y']]
```

See also · [Collection.mapToGroups()](mapping.md#maptogroups) · [Collection.groupBy()](grouping.md#groupby)

## mapToGroups()

**Collection** · Returns new collection

Like mapToDictionary(), but every group is a collection.

```text
mapToGroups(callable $callback): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->mapToGroups(fn ($u) => [strlen($u['name']) => $u['id']])->all();
// => [3 => [1, 2]]
```

### Group the source keys by value

```php
return collection(['x' => 2, 'y' => 2])->mapToGroups(fn ($v, $k) => [$v => $k])->toArray();
// => [2 => ['x', 'y']]
```

See also · [Collection.mapToDictionary()](mapping.md#maptodictionary) · [Collection.groupBy()](grouping.md#groupby)

## mapKeys()

**Collection** · Returns new collection

Change only the keys: `$callback`(`$key`, `$value`) returns the new key.

```text
mapKeys(callable $callback): static
```

```php
return collection(['NAME' => 'Ada'])->mapKeys(strtolower(...))->all();
// => ['name' => 'Ada']
```

### Build keys from names and values

```php
return collection(['x' => 2])->mapKeys(fn ($key, $value) => $key.$value)->all();
// => ['x2' => 2]
```

See also · [Collection.map()](mapping.md#map) · [Collection.mapWithKeys()](mapping.md#mapwithkeys)

## mapSpread()

**Collection** · Returns new collection

Map each item by spreading it as arguments. The key is passed last.

```text
mapSpread(callable $callback): static
```

```php
return collection([[2, 3], [4, 5]])->mapSpread(fn ($x, $y) => $x * $y)->all();
// => [6, 20]
```

### Include the original row key

```php
return collection(['A' => [3, 5]])->mapSpread(fn ($x, $y, $key) => $key.($x + $y))->all();
// => ['A' => 'A8']
```

See also · [Collection.eachSpread()](mapping.md#eachspread)

## mapInto()

**Collection** · Returns new collection

Map each item into a new `$class`(`$item`, `$key`). Backed enums use `$class`::from(`$item`).

```text
mapInto(string $class): static
```

```php
enum Size: string { case Small = 'S'; }
return collection(['S'])->mapInto(Size::class)->first()->name;
// => 'Small'
```

### Pass the source key to the constructor

```php
class Label { public function __construct(public string $value, public int $id) {} }
return collection([7 => 'Ada'])->mapInto(Label::class)->first()->id;
// => 7
```

See also · [Collection.map()](mapping.md#map) · [Collection.cast()](reshaping.md#cast)

## flatMap()

**Collection** · Returns new collection

Map and collapse one level.

```text
flatMap(callable $callback): static
```

```php
return collection([2, 3])->flatMap(fn ($n) => [$n, -$n])->all();
// => [2, -2, 3, -3]
```

### Return no entries for an empty child list

```php
return collection([['tags' => []], ['tags' => ['a', 'b']]])->flatMap(fn ($r) => $r['tags'])->all();
// => ['a', 'b']
```

See also · [LazyCollection.flatMap()](streams.md#flatmap) · [Collection.collapse()](structure.md#collapse) · [Collection.flatten()](structure.md#flatten)

## filterMap()

**Collection** · Returns new collection

Map and drop null/false results in one pass (keys preserved).

```text
filterMap(callable $callback): static
```

```php
return collection([0, 1, 2])->filterMap(fn ($n) => $n === 1 ? null : $n * 2)->all();
// => [0 => 0, 2 => 4]
```

### Keep zero and empty strings

```php
return collection([false, null, '', 0])->filterMap(fn ($v) => $v)->all();
// => [2 => '', 3 => 0]
```

See also · [LazyCollection.filterMap()](streams.md#filtermap) · [Collection.filter()](filtering.md#filter) · [Collection.map()](mapping.md#map)

## each()

**Collection**

Call `$callback`(`$item`, `$key`) for every item. Return false to stop.

Returning false from the callback stops iteration.

```text
each(callable $callback): static
```

```php
$seen = [];
collection([1, 2, 3])->each(function ($n) use (&$seen) {
    $seen[] = $n;
    return $n < 2;
});
return $seen;
// => [1, 2]
```

See also · [LazyCollection.each()](streams.md#each) · [Collection.map()](mapping.md#map) · [Collection.transform()](writing.md#transform)

## eachSpread()

**Collection**

Like each(), spreading every item as arguments (the key is passed last).

```text
eachSpread(callable $callback): static
```

```php
$log = new ArrayObject();
collection([[1, 2]])->eachSpread(fn ($a, $b) => $log->append($a + $b));
return $log->getArrayCopy();
// => [3]
```

### Stop after one tuple

```php
$log = new ArrayObject();
collection([[1], [2]])->eachSpread(function ($value, $key) use ($log) {
    $log[$key] = $value;
    return false;
});
return $log->getArrayCopy();
// => [1]
```

See also · [Collection.mapSpread()](mapping.md#mapspread)

## reduce()

**Collection**

Reduce to a single value with `$callback`(`$carry`, `$item`, `$key`).

Empty input returns the initial value.

```text
reduce(callable $callback, mixed $initial = NULL): mixed
```

```php
return collection([1, 2])->reduce(fn ($sum, $n) => $sum + $n, 10);
// => 13
```

### Build a keyed index from the carry

```php
return collection(['a' => 10])->reduce(fn ($index, $value, $key) => $index + [$key => $value], []);
// => ['a' => 10]
```

### Choose an initial value for empty input

```php
return collection()->reduce(fn ($sum, $n) => $sum + $n, 0);
// => 0
```

See also · [LazyCollection.reduce()](streams.md#reduce) · [Collection.reduceWithKeys()](mapping.md#reducewithkeys) · [Collection.scan()](mapping.md#scan) · [Collection.reduceInto()](mapping.md#reduceinto)

## reduceWithKeys()

**Collection**

Alias for reduce(), whose callback also receives each item's key.

```text
reduceWithKeys(callable $callback, mixed $initial = NULL): mixed
```

```php
return collection(['a' => 2])->reduceWithKeys(fn ($s, $v, $k) => $s.$k.$v, '');
// => 'a2'
```

### Build a keyed index from the carry

```php
return collection(['a' => 10])->reduceWithKeys(fn ($index, $value, $key) => $index + [$key => $value], []);
// => ['a' => 10]
```

See also · [Collection.reduce()](mapping.md#reduce) · [Collection.scan()](mapping.md#scan) · [Collection.reduceInto()](mapping.md#reduceinto) · [Collection.reduceSpread()](mapping.md#reducespread)

## reduceInto()

**Collection**

Let the callback mutate the accumulator and return the accumulator.

```text
reduceInto(mixed $initial, callable $callback): mixed
```

```php
return collection([1, 2])->reduceInto(new ArrayObject(), fn ($a, $n) => $a->append($n * 2))->getArrayCopy();
// => [2, 4]
```

### Update an accumulator by reference

```php
return collection([2, 3])->reduceInto(1, function (&$product, $value) { $product *= $value; });
// => 6
```

See also · [Collection.reduce()](mapping.md#reduce) · [Collection.reduceWithKeys()](mapping.md#reducewithkeys) · [Collection.scan()](mapping.md#scan) · [Collection.reduceSpread()](mapping.md#reducespread)

## reduceSpread()

**Collection**

Reduce to several values: the callback receives (...`$carry`, `$item`, `$key`) and must return an array of new carry values.

```text
reduceSpread(callable $callback, mixed ...$initial): array
```

```php
return collection([1, 2])->reduceSpread(fn ($sum, $count, $n) => [$sum + $n, $count + 1], 0, 0);
// => [3, 2]
```

### Keep the original carries on empty input

```php
return collection([])->reduceSpread(fn ($a, $b, $item) => [$a + $item, $b + 1], 0, 0);
// => [0, 0]
```

See also · [Collection.reduce()](mapping.md#reduce) · [Collection.reduceWithKeys()](mapping.md#reducewithkeys) · [Collection.scan()](mapping.md#scan) · [Collection.reduceInto()](mapping.md#reduceinto)

## scan()

**Collection** · Returns new collection

Running reduce: every intermediate carry, keys preserved.

```text
scan(callable $callback, mixed $initial = NULL): static
```

```php
return collection([1, 2, 3])->scan(fn ($sum, $n) => $sum + $n, 0)->all();
// => [1, 3, 6]
```

See also · [Collection.reduce()](mapping.md#reduce) · [Collection.reduceWithKeys()](mapping.md#reducewithkeys) · [Collection.reduceInto()](mapping.md#reduceinto) · [Collection.reduceSpread()](mapping.md#reducespread)

## mapPath()

**Collection** · Returns new collection

Transform the value(s) at `$path` inside every item, leaving the rest intact. Wildcards apply the callback to each match. The callback receives (`$value`, `$itemKey`). Objects on the path are cloned, never mutated.

Use `Path::of('unit.price')` for a literal dotted column. Missing fields are left untouched.

```text
mapPath(Path|array|string|int $path, callable $callback): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->mapPath('name', strtoupper(...))->all();
// => [['id' => 1, 'name' => 'ZOE'], ['id' => 2, 'name' => 'ADA']]
```

### Update every child within each record

```php
return collection([['tags' => ['a', 'b']]])->mapPath('tags.*', strtoupper(...))->all();
// => [['tags' => ['A', 'B']]]
```

### Treat a dotted column name as one key

```php
return collection([['item.qty' => 2]])->mapPath(Path::of('item.qty'), fn ($n) => $n + 1)->all();
// => [['item.qty' => 3]]
```

See also · [LazyCollection.mapPath()](streams.md#mappath) · [Collection.evolve()](mapping.md#evolve) · [Collection.cast()](reshaping.md#cast)

## evolve()

**Collection** · Returns new collection

Apply several mapPath() transformations at once.

```text
evolve(array $transformers): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->evolve(['name' => strtolower(...)])->all();
// => [['id' => 1, 'name' => 'zoe'], ['id' => 2, 'name' => 'ada']]
```

### Apply different callbacks to two fields

```php
return collection([['name' => ' Ada ', 'qty' => 2]])
    ->evolve(['name' => trim(...), 'qty' => fn ($n) => $n * 2])->all();
// => [['name' => 'Ada', 'qty' => 4]]
```

See also · [Collection.mapPath()](mapping.md#mappath) · [Collection.cast()](reshaping.md#cast)

## pluck()

**Collection** · Returns new collection

Values at a path (or callback) across all items. Missing paths give null.

Without a key selector the result is a list. A key selector can overwrite earlier values when materialized.

```text
pluck(mixed $value, mixed $key = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->pluck('name', 'id')->all();
// => [1 => 'Zoe', 2 => 'Ada']
```

### Read nested fields and retain missing positions

```php
return collection([['profile' => ['name' => 'Ada']], []])->pluck('profile.name')->all();
// => ['Ada', null]
```

### Compute values with a callback

```php
return collection([['qty' => 2]])->pluck(fn ($r) => $r['qty'] * 3)->all();
// => [6]
```

See also · [LazyCollection.pluck()](streams.md#pluck) · [Collection.select()](reading.md#select) · [Collection.only()](reading.md#only) · [Collection.except()](reading.md#except)
