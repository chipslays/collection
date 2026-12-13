# Memory and performance

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

Start by deciding how much input needs to be live at once. A lazy source avoids loading the entire input at startup. The downstream operations still determine peak memory.

## Estimate the working set

| Pattern | What stays in memory |
|---|---|
| Lazy map, filter, reduce to a scalar | Current record, pipeline state and accumulator |
| CSV and text | Largest record, conversion buffers and downstream values |
| Chunk or sliding window | Up to the configured batch or window size |
| Unique or membership test | Seen identities or lookup values |
| Remember | Consumed prefix and potentially an open cursor |
| Sort, group, collect, JSON output | Materialized data and any derived arrays or strings |
| Many-to-many join | Input indexes and potentially a pair for every matching combination |

## Limit work early

```php
$log = new ArrayObject();
LazyCollection::range(1, 5)->tapEach(fn ($v) => $log->append($v))->take(2)->all();
return $log->getArrayCopy();
// => [1, 2]
```

`filter(...)->take(10)` searches for ten matches. `take(10)->filter(...)` searches only the first ten rows. A rare predicate on an infinite stream can run forever. Place a bound on the input if that matters.

## Benchmark locally

In a development checkout run `composer bench:lazy`. The benchmark streams one million synthetic records with a 32 MiB PHP memory limit and checks the count and checksum. Run `php -d memory_limit=32M benchmarks/lazy.php 100000 250` for a smaller trial. Measure with representative field sizes and the actual reader. A synthetic benchmark cannot predict database buffering or network throughput.
