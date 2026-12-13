# Lazy collections

[Documentation](README.md)

Available since **2.1.0**.

Use `Collection\LazyCollection` when a source may be large, expensive or infinite. Supply a closure that opens the source and yields records. The closure runs when a consumer requests the first record.

```php
use Collection\LazyCollection;

$orders = LazyCollection::make(static function () {
    $file = new SplFileObject('orders.ndjson');
    foreach ($file as $line) {
        if (is_string($line) && trim($line) !== '') {
            yield json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        }
    }
});

$orders->where('paid')
    ->remapStrict(['id' => 'order.id', 'total' => 'amount'])
    ->cast(['total' => 'strict_int'])
    ->chunk(500, preserveKeys: false)
    ->each(fn ($batch) => saveBatch($batch->all()));
```

Here `saveBatch` is the application's storage callback. Each batch is an ordinary `Collection`. Returning `false` from `each` stops consumption. Use a generator with `try/finally` if your source needs explicit cleanup.

## Creating and repeating a sequence

```php
LazyCollection::range(1, 1_000_000_000)
    ->filter(fn ($n) => $n % 2 === 0)
    ->take(3)
    ->values()
    ->all(); // [2, 4, 6]

$rows = LazyCollection::make(fn () => readRows(), wildcard: '#', delimiter: '/');
$names = $rows->pluck('profile/name')->take(10)->collect();
```

- `new LazyCollection($source)` and `LazyCollection::make($source)` accept an iterable or a closure returning an iterable. A factory must supply a fresh iterable for each pass. Arrays replay. Other iterators follow their own rewind rules.
- A directly supplied `Generator` is one-shot. A second traversal throws `LogicException`, even after a short read such as `first()`. A zero-length `take(0)` leaves it untouched.
- `range($from, $to, $step = 1)` includes reachable endpoints, counts down automatically and requires a positive integer step.
- `$collection->lazy()` takes a shallow snapshot of existing items and defers later operations. Start with `LazyCollection::make` to avoid loading the source into memory. `collect()` materializes the sequence with its wildcard and delimiter.
- `remember()` caches only consumed records and replays them by position, including repeated keys. Call it **before** the first read. Readers share one cursor, cached values and any exception at the point where it occurred. A partial read can keep the underlying resource open until the buffer is exhausted or released.

```php
$cached = LazyCollection::make($generator)->remember();
$first = $cached->first();
$preview = $cached->take(5)->values()->all(); // reuses the first row
```

## Operations

| Methods | Behavior |
|---|---|
| [`compact` / `compactRecursive`](transforming.md#compact--compactrecursive) | Drop nulls as records arrive. Recursive cleanup works on one record at a time. |
| [`defaults` / `defaultsRecursive`](combining.md#defaults--defaultsrecursive) | Apply defaults by source key. The finite fallback is cached on first use. Unseen keys are emitted after the source ends. |
| [`expand`](transforming.md#expand) | Stream parents and their children. `take()` can stop inside a child generator. |
| `map`, `filterMap`, `mapPath`, `cast`, `remap`, `remapStrict` | Transform one item at a time using [the same paths](paths.md) and [casters](reshaping.md) as Collection. A row error surfaces when it is reached. |
| `flatMap`, `collapse` | Stream inner iterables in order with fresh integer keys. Each inner value must be iterable. |
| `filter`, `reject`, `where`, `whereStrict`, `whereHas`, `whereNull`, `whereNotNull`, `wherePresent`, `whereMissing` | Preserve keys. Two-argument `filter` and `reject` compare strictly. Two-argument `where` compares loosely. |
| `whereIn`, `whereNotIn`, `whereInStrict`, `whereNotInStrict` | Snapshot the finite lookup values on the first input item and reuse them. |
| `keys`, `values`, `keyBy`, `pluck` | Change keys or select fields. `pluck` without a key reindexes. |
| `skip`, `take` | Accept non-negative counts. `take(n)` stops without asking for another input after the nth result. |
| `skipWhile`, `skipUntil`, `takeWhile`, `takeUntil` | Accept a predicate or a strict value. A take operation reads the boundary item to test it and excludes it. |
| `unique`, `uniqueStrict` | Keep the first occurrence and retain seen values. `unique` uses loose comparisons. |
| `chunk($size, $preserveKeys = true)` | Yield batches including the final partial batch. Duplicate keys within a preserved batch throw. |
| `sliding($size = 2, $step = 1)` | Yield complete windows with fresh integer keys. Sizes and steps must be positive. |
| `tapEach` | Run a side effect only as each record is consumed. |
| `first`, `firstWhere`, `firstOrFail`, `contains`, `every`, `isEmpty`, `isNotEmpty`, `each` | Consume only the records needed to decide the result or reach a stop condition. |
| `last`, `count`, `reduce`, `sum`, `avg`, `min`, `max` | Consume the entire sequence without collecting it. `avg`, `min` and `max` skip nulls. |
| `all`, `toArray`, `collect`, `toJson`, `jsonSerialize` | Materialize the entire sequence. Use `collect()` before sorting, grouping, joining or calling other eager methods. |

## Keys and memory

Iteration preserves repeated keys. On conversion to a PHP array, the last item for a key wins. Call `values()` before `all()` or `collect()` to keep all records when paginated sources restart their keys. Use `chunk(500, false)` for the same reason.

Streaming transforms retain the current record and pipeline state. Windows and batches retain up to their configured size. `unique`, membership lookups and `remember` need additional storage. A matching wildcard may materialize nested data within a record. Apply a limit before collecting or JSON-encoding an unbounded sequence.

Run `composer bench:lazy` in a source checkout to stream one million synthetic records with a 32 MiB PHP memory limit. The [script](../benchmarks/lazy.php) verifies the read count and checksum. Use `php -d memory_limit=32M benchmarks/lazy.php 100000 250` to change the input and batch sizes.
