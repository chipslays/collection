# Slicing reference

[All methods](../methods.md) · [Guide](../slicing.md) · [Running examples](../getting-started.md#running-examples)

## nth()

**Collection** · Returns new collection

Every `$step`-th item starting at `$offset` (re-indexed).

```text
nth(int $step, int $offset = 0): static
```

```php
return collection([1, 2, 3, 4])->nth(2, 1)->all();
// => [2, 4]
```

### Start at the first item

```php
return collection([1, 2, 3])->nth(2)->all();
// => [1, 3]
```

See also · [Collection.slice()](slicing.md#slice)

## slice()

**Collection** · Returns new collection

array_slice(). Keys are preserved unless `$preserveKeys` is false.

```text
slice(int $offset, ?int $length = NULL, bool $preserveKeys = true): static
```

```php
return collection([1, 2, 3])->slice(1, 1)->all();
// => [1 => 2]
```

### Count backward and reset positions

```php
return collection([1, 2, 3])->slice(-2, preserveKeys: false)->all();
// => [2, 3]
```

See also · [Collection.nth()](slicing.md#nth)

## take()

**Collection** · Returns new collection

First `$limit` items, or the last ones for a negative limit.

Taking zero items produces an empty result.

```text
take(int $limit): static
```

```php
return collection([1, 2, 3])->take(2)->all();
// => [1, 2]
```

### Count from the end on eager input

```php
return collection([1, 2, 3])->take(-1)->all();
// => [2 => 3]
```

See also · [LazyCollection.take()](streams.md#take) · [Collection.slice()](slicing.md#slice) · [Collection.skip()](slicing.md#skip)

## skip()

**Collection** · Returns new collection

Everything after the first `$count` items.

```text
skip(int $count): static
```

```php
return collection([1, 2, 3])->skip(2)->all();
// => [2 => 3]
```

### Count from the end on eager input

```php
return collection([1, 2, 3])->skip(-1)->all();
// => [2 => 3]
```

See also · [LazyCollection.skip()](streams.md#skip) · [Collection.slice()](slicing.md#slice) · [Collection.take()](slicing.md#take)

## forPage()

**Collection** · Returns new collection

Items of a 1-based page.

```text
forPage(int $page, int $perPage): static
```

```php
return collection([1, 2, 3])->forPage(2, 2)->all();
// => [2 => 3]
```

### Request a page beyond the result set

```php
return collection([1])->forPage(perPage: 3, page: 5);
// => []
```

See also · [Collection.paginate()](slicing.md#paginate)

## paginate()

**Collection**

Page items plus metadata. 'data' is a re-indexed collection.

```text
paginate(int $perPage, int $page = 1): array
```

```php
return collection([1, 2, 3])->paginate(2, page: 2);
// => ['data' => [3], 'total' => 3, 'per_page' => 2, 'current_page' => 2, 'last_page' => 2, 'from' => 3, 'to' => 3]
```

### Request a page beyond the result set

```php
return collection([1])->paginate(perPage: 3, page: 5);
// => ['data' => [1], 'total' => 1, 'per_page' => 3, 'current_page' => 1, 'last_page' => 1, 'from' => 1, 'to' => 1]
```

See also · [Collection.forPage()](slicing.md#forpage)

## chunk()

**Collection** · Returns new collection

Chunks of `$size`. An empty collection for `$size` &lt; 1.

The final batch may be smaller than the requested size.

```text
chunk(int $size, bool $preserveKeys = true): static
```

```php
return collection([1, 2, 3])->chunk(2)->all();
// => [[1, 2], [2 => 3]]
```

### Start each batch at zero

```php
return collection([3, 4, 5])->chunk(2, preserveKeys: false)->toArray();
// => [[3, 4], [5]]
```

See also · [LazyCollection.chunk()](streams.md#chunk) · [Collection.chunkWhile()](slicing.md#chunkwhile) · [Collection.chunkBy()](slicing.md#chunkby) · [Collection.sliding()](slicing.md#sliding)

## chunkWhile()

**Collection** · Returns new collection

Start a new chunk whenever `$callback`(`$item`, `$key`, `$currentChunk`) returns false.

```text
chunkWhile(callable $callback): static
```

```php
return collection([1, 2, 5])->chunkWhile(fn ($n, $key, $chunk) => $n === $chunk->last() + 1)->all();
// => [[1, 2], [2 => 5]]
```

### Start a new group at a repeated separator

```php
return collection([1, 0, 1, 0])->chunkWhile(fn ($v) => $v !== 0)->toArray();
// => [[1], [1 => 0, 2 => 1], [3 => 0]]
```

See also · [Collection.chunk()](slicing.md#chunk) · [Collection.chunkBy()](slicing.md#chunkby) · [Collection.sliding()](slicing.md#sliding)

## chunkBy()

**Collection** · Returns new collection

Group adjacent items whose path values or callback results compare equal.

```text
chunkBy(mixed $key): static
```

```php
return collection([['id' => 1], ['id' => 1], ['id' => 2]])->chunkBy('id')->all();
// => [[['id' => 1], ['id' => 1]], [2 => ['id' => 2]]]
```

### Compute the grouping key

```php
return collection([1, 3, 2, 1])->chunkBy(fn ($v) => $v % 2)->toArray();
// => [[1, 3], [2 => 2], [3 => 1]]
```

See also · [Collection.chunk()](slicing.md#chunk) · [Collection.chunkWhile()](slicing.md#chunkwhile) · [Collection.sliding()](slicing.md#sliding)

## sliding()

**Collection** · Returns new collection

Sliding windows of `$size` items, advancing `$step` items each time.

```text
sliding(int $size = 2, int $step = 1): static
```

```php
return collection([1, 2, 3])->sliding(2)->all();
// => [[1, 2], [1 => 2, 2 => 3]]
```

### Use non-overlapping windows

```php
return collection([1, 2, 3, 4, 5])->sliding(2, step: 2)->toArray();
// => [[1, 2], [2 => 3, 3 => 4]]
```

See also · [LazyCollection.sliding()](streams.md#sliding) · [Collection.chunk()](slicing.md#chunk) · [Collection.chunkWhile()](slicing.md#chunkwhile) · [Collection.chunkBy()](slicing.md#chunkby)

## split()

**Collection** · Returns new collection

Split into `$numberOfGroups` groups whose sizes differ by at most one.

```text
split(int $numberOfGroups): static
```

```php
return collection([1, 2, 3, 4, 5, 6, 7])->split(3)->all();
// => [[1, 2, 3], [4, 5], [6, 7]]
```

### Request more groups than records

```php
return collection([1, 2])->split(5)->toArray();
// => [[1], [2]]
```

See also · [Collection.splitIn()](slicing.md#splitin)

## splitIn()

**Collection** · Returns new collection

Split into `$numberOfGroups` groups, filling the first groups completely.

```text
splitIn(int $numberOfGroups): static
```

```php
return collection([1, 2, 3, 4, 5, 6, 7])->splitIn(3)->all();
// => [[1, 2, 3], [3 => 4, 4 => 5, 5 => 6], [6 => 7]]
```

### Request more groups than records

```php
return collection([1, 2])->splitIn(5)->toArray();
// => [[1], [1 => 2]]
```

See also · [Collection.split()](slicing.md#split)

## reverse()

**Collection** · Returns new collection

Reverse the order. Keys are preserved unless `$preserveKeys` is false.

```text
reverse(bool $preserveKeys = true): static
```

```php
return collection([1, 2])->reverse()->all();
// => [1 => 2, 0 => 1]
```

### Reindex the reversed values

```php
return collection([1, 2])->reverse(preserveKeys: false)->all();
// => [2, 1]
```

See also · [Collection.sortDesc()](sorting.md#sortdesc)

## shuffle()

**Collection** · Returns new collection

Random order (re-indexed). Pass a Randomizer for a seeded/secure engine.

```text
shuffle(?Random\Randomizer $randomizer = NULL): static
```

```php
return collection([1, 2, 3])->shuffle(new Random\Randomizer(new Random\Engine\Mt19937(42)))->all();
// => [3, 2, 1]
```

### Check the output keys after shuffling

```php
return collection(['x' => 1, 'y' => 2])->shuffle()->keys()->all();
// => [0, 1]
```

See also · [Collection.random()](slicing.md#random)

## random()

**Collection**

One random item, or a collection of `$number` random items. `$number` may be a callable receiving the collection. Pass a Randomizer for a seeded/secure engine.

```text
random(mixed $number = NULL, bool $preserveKeys = false, ?Random\Randomizer $randomizer = NULL): mixed
```

```php
return collection([1, 2, 3])->random(2)->unique()->count();
// => 2
```

### Draw one value from a singleton

```php
return collection(['Ada'])->random();
// => 'Ada'
```

See also · [Collection.shuffle()](slicing.md#shuffle)

## takeUntil()

**Collection** · Returns new collection

Items before the first one equal to `$value` (strict) or passing a callable.

```text
takeUntil(mixed $value): static
```

```php
return collection([1, 2, 3, 1])->takeUntil(fn ($n) => $n === 3)->all();
// => [1, 2]
```

### Use a literal boundary value

```php
return collection([1, 1, 3, 1])->takeUntil(1)->all();
// => []
```

See also · [LazyCollection.takeUntil()](streams.md#takeuntil) · [Collection.takeWhile()](slicing.md#takewhile) · [Collection.skipUntil()](slicing.md#skipuntil) · [Collection.skipWhile()](slicing.md#skipwhile)

## takeWhile()

**Collection** · Returns new collection

Items while they are equal to `$value` (strict) or pass a callable.

```text
takeWhile(mixed $value): static
```

```php
return collection([1, 2, 3, 1])->takeWhile(fn ($n) => $n < 3)->all();
// => [1, 2]
```

### Use a literal boundary value

```php
return collection([1, 1, 3, 1])->takeWhile(1)->all();
// => [1, 1]
```

See also · [LazyCollection.takeWhile()](streams.md#takewhile) · [Collection.takeUntil()](slicing.md#takeuntil) · [Collection.skipUntil()](slicing.md#skipuntil) · [Collection.skipWhile()](slicing.md#skipwhile)

## skipUntil()

**Collection** · Returns new collection

Items from the first one equal to `$value` (strict) or passing a callable.

```text
skipUntil(mixed $value): static
```

```php
return collection([1, 2, 3, 1])->skipUntil(fn ($n) => $n === 3)->all();
// => [2 => 3, 3 => 1]
```

### Use a literal boundary value

```php
return collection([1, 1, 3, 1])->skipUntil(1)->all();
// => [1, 1, 3, 1]
```

See also · [LazyCollection.skipUntil()](streams.md#skipuntil) · [Collection.takeUntil()](slicing.md#takeuntil) · [Collection.takeWhile()](slicing.md#takewhile) · [Collection.skipWhile()](slicing.md#skipwhile)

## skipWhile()

**Collection** · Returns new collection

Items after the leading run equal to `$value` (strict) or passing a callable.

```text
skipWhile(mixed $value): static
```

```php
return collection([1, 2, 3, 1])->skipWhile(fn ($n) => $n < 3)->all();
// => [2 => 3, 3 => 1]
```

### Use a literal boundary value

```php
return collection([1, 1, 3, 1])->skipWhile(1)->all();
// => [2 => 3, 3 => 1]
```

See also · [LazyCollection.skipWhile()](streams.md#skipwhile) · [Collection.takeUntil()](slicing.md#takeuntil) · [Collection.takeWhile()](slicing.md#takewhile) · [Collection.skipUntil()](slicing.md#skipuntil)
