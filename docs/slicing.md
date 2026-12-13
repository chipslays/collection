# Slice, page and batch

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Slicing reference](reference/slicing.md) · [Streaming batches](lazy.md#keys-and-memory)

## Page through a list

```php
return collection([1, 2, 3])->paginate(2, page: 2);
// => ['data' => [3], 'total' => 3, 'per_page' => 2, 'current_page' => 2, 'last_page' => 2, 'from' => 3, 'to' => 3]
```

Pages start at one. Use `forPage` when the caller only needs items. `slice` takes an offset and optional length. On eager collections, negative `take` selects a suffix. Lazy limits must be non-negative.

## Fixed batches or a fixed number of groups

```php
$sizes = new ArrayObject();
LazyCollection::range(1, 7)->chunk(3, preserveKeys: false)
    ->each(fn ($batch) => $sizes->append($batch->count()));
return $sizes->getArrayCopy();
// => [3, 3, 1]
```

`chunk` takes the maximum size. `split` and `splitIn` take the desired group count. Compare their [last group sizes](reference/slicing.md#split). `chunkBy` groups consecutive matching keys, so sort first if equal keys are scattered.

## Rolling windows

```php
return collection([12, 16, 15])->sliding(2)
    ->map(fn ($pair) => $pair->last() - $pair->first())->all();
// => [4, -1]
```

Only complete windows are emitted. Increase the step to skip positions between windows. Use `nth` to sample individual values.

## Reproducible random order

```php
return collection([1, 2, 3])->shuffle(new Random\Randomizer(new Random\Engine\Mt19937(42)))->all();
// => [3, 2, 1]
```

Supply a seeded Randomizer for repeatable test data. `random()` selects a single value while `random(1)` returns a collection.


## Quick reference

- <a id="slice" name="slice"></a>[slice()](reference/slicing.md#slice)
- <a id="take--skip" name="take--skip"></a>[take()](reference/slicing.md#take) · [skip()](reference/slicing.md#skip)
- <a id="forpage" name="forpage"></a>[forPage()](reference/slicing.md#forpage)
- <a id="paginate" name="paginate"></a>[paginate()](reference/slicing.md#paginate)
- <a id="chunk" name="chunk"></a>[chunk()](reference/slicing.md#chunk)
- <a id="chunkwhile" name="chunkwhile"></a>[chunkWhile()](reference/slicing.md#chunkwhile)
- <a id="chunkby" name="chunkby"></a>[chunkBy()](reference/slicing.md#chunkby)
- <a id="sliding" name="sliding"></a>[sliding()](reference/slicing.md#sliding)
- <a id="split--splitin" name="split--splitin"></a>[split()](reference/slicing.md#split) · [splitIn()](reference/slicing.md#splitin)
- <a id="nth" name="nth"></a>[nth()](reference/slicing.md#nth)
- <a id="pad" name="pad"></a>[pad()](reference/structure.md#pad)
- <a id="shuffle" name="shuffle"></a>[shuffle()](reference/slicing.md#shuffle)
- <a id="random" name="random"></a>[random()](reference/slicing.md#random)
