# Troubleshooting

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

Find a symptom, reproduce it on a small input and check the suggested boundary.

## My JSON list became an object

```php
return collection([2 => 'Ada'])->toJson();
// => '{"2":"Ada"}'
```

Filtering, sorting and keyed lookups can leave numeric gaps. Call [values](reference/reading.md#values) after the last operation that preserves keys if the output contract is a list.

## My fallback never runs

`get` preserves an explicit null. Check [has](reference/reading.md#has) for presence. Use a null-coalescing fallback only if null and missing truly mean the same thing.

## A dotted key reads the wrong value

A literal top-level key can shadow a nested path. Use [Path::of](paths.md#literal-path-objects) with one segment for the literal or separate segments for nested keys.

## Rows disappear after indexing

```php
$pages = LazyCollection::make(function () {
    yield from ['first'];
    yield from ['second'];
});
return $pages->values()->all();
// => ['first', 'second']
```

A PHP array stores only one value per key. Use [groupBy](reference/grouping.md#groupby) for one-to-many relationships or [keyByOrFail](reference/grouping.md#keybyorfail) to detect collisions. On streams, call `values` before converting to an array.

## A second pass fails or returns nothing

A generator object is consumed once. Use a factory returning a fresh generator, or [remember](reference/streams.md#remember) before reading a finite sequence. Rewind borrowed seekable streams yourself.

## CSV reports a column mismatch

Inspect [the failing record](cookbook.md#locate-a-malformed-csv-record). Check delimiter, header, quoting and physical line numbers before choosing a recovery policy. An encoding error requires the correct source encoding.

## The pipeline still runs out of memory

Move the lazy boundary back to the reader. Check for `all`, `collect`, `toJson`, an unbounded replay cache or a growing set of distinct keys. See [memory estimates](performance.md).

## My update had no effect

Assign the result of `map` or `rename`. Check the [in-place list](getting-started.md#new-collection-or-in-place) before sharing a collection between services.
