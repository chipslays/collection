# Lazy collections

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

**Since 2.1.0** · [All lazy methods](reference/streams.md) · [File recipes](cookbook.md#files-and-streams) · [Memory guide](performance.md)

Plan a sequence of operations and request only the items you need. A generator can provide input before it even knows how many records exist.

```php
$ids = LazyCollection::make(function () {
    for ($i = 1; ; $i++) {
        yield $i;
    }
});
return $ids->take(3)->all();
// => [1, 2, 3]
```

`map` and `filter` describe work. `first`, `each` or a foreach loop starts reading. `all` asks for everything left in the iteration. Calling `lazy()` on an eager collection defers later operations only.

## Reading files

Both readers accept a path, an open PHP stream or a closure that opens a fresh stream. The examples use `php://temp` so they run without files. In an application replace `$file` with a path such as `__DIR__.'/orders.csv'`.

| Source | Next pass | Who closes it? |
|---|---|---|
| File path | Opens from the beginning | Reader, including on early stop or exception |
| Factory such as `fn () => fopen($path, 'rb')` | Calls the factory again | Reader |
| Borrowed stream | Starts at the current cursor | Caller. Rewind a seekable stream before reusing it |

Both readers accept LF, CRLF and an unterminated last line. The default keys start at zero. With `lineNumbers: true` the first physical line in this pass is one. A multiline record gets its first line number.

### lines()

[Signature and defaults](reference/streams.md#lines)

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "# start\nOK\nERROR timeout\nERROR busy\n");
rewind($file);
return LazyCollection::lines($file, comment: '#', lineNumbers: true, maxLineBytes: 4096)
    ->filter(fn ($line) => str_contains($line, 'ERROR'))->take(1)->all();
// => [3 => 'ERROR timeout']
```

By default only line endings are removed. Empty lines, spaces and `'0'` survive. `trim: true` trims before `skipEmpty` and `comment` checks. `keepLineEndings: true` appends the original ending to the processed text. It never invents a final newline. For JSON per line see [NDJSON](cookbook.md#stream-ndjson).

### csv()

[Signature and defaults](reference/streams.md#csv)

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "ID;NAME\n007;Ada\n");
rewind($file);
return LazyCollection::csv($file, header: fn ($h) => array_map('strtolower', $h), delimiter: ';')
    ->pluck('name', 'id')->all();
// => ['007' => 'Ada']
```

The first accepted record supplies names by default. Names must be unique and nonblank. Values arrive as strings and empty fields stay empty strings. Use `cast` only for columns that actually represent typed values.

| Option | Default | Behavior |
|---|---|---|
| `header` | `true` | Use the first record, disable headers with `false`, supply a list of names, or transform the first record with a closure. A name list does not consume a record. |
| `delimiter` | `','` | Column separator. For TSV use `"\t"`. |
| `enclosure` | `'"'` | Quote character. Double it inside a quoted field to represent a literal quote. Embedded newlines and delimiters are preserved. |
| `escape` | `''` | Optionally allow a separate escape byte for the enclosure or the escape itself, e.g. `escape: '\\'`. Controls must be distinct single bytes other than CR or LF. |
| `skipEmpty` | `true` | Ignore blank physical lines between records. Quoted empty strings, rows of delimiters and blank lines inside quoted values remain data. |
| `trim` | `false` | Trim each parsed field, including quoted values and file headers. Accept spaces and tabs around quoted fields. |
| `onMismatch` | `'throw'` | Handle rows whose width differs from the header. See below. |
| `maxRecordBytes` | `null` | Bound each physical line and the sum of all lines in one CSV record. |
| `wildcard`, `pathDelimiter` | `'*'`, `'.'` | Configure subsequent collection operations independently of the CSV delimiter. Use `Path::of('user.id')` to read a literal dotted column. |

#### Read a headerless file

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "7\tAda\n8\tZoe");
rewind($file);
return LazyCollection::csv($file, delimiter: "\t", header: ['id', 'name'])->first();
// => ['id' => '7', 'name' => 'Ada']
```

To replace an existing one-line header, combine `skip: 1` with an explicit name list. To return positional fields instead, use `header: false`. See [embedded newlines](cookbook.md#read-a-quoted-multiline-field).

#### Handling uneven records

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "id,name\n7,Ada\n8");
rewind($file);
try {
    return LazyCollection::csv($file)->count();
} catch (\Collection\Exceptions\CsvException $error) {
    return [$error->startLine, $error->expectedColumns, $error->actualColumns];
}
// => [3, 2, 1]
```

With headers enabled, the default is to throw. Use `onMismatch: 'skip'` to omit uneven records or [pad short rows](cookbook.md#accept-a-missing-trailing-column) with null. Padding still rejects extra columns. Headerless positional records may vary in width.

A custom callback receives positional fields, names and the starting line. Return a list of the expected length containing strings or nulls, or return null to skip. Invalid quoting always throws because the next record boundary may be ambiguous.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "id,name\n7,Ada,\n8,Zoe");
rewind($file);

return LazyCollection::csv($file, onMismatch: function ($fields, $names, $line) {
    if (count($fields) === count($names) + 1 && end($fields) === '') {
        return array_slice($fields, 0, -1);
    }
    throw new UnexpectedValueException("Check line {$line}");
})->pluck('name')->all();
// => ['Ada', 'Zoe']
```

### Shared options

- `skip: 0` discards a number of physical lines before parsing, including any preamble. Use it only at a record boundary. Use `->skip(n)` after the reader to skip parsed data rows.
- `comment: null` disables comments. A non-empty prefix ignores matching lines between records. With trimming enabled, indentation can precede the prefix.
- `stripBom: true` removes an initial UTF-8 BOM. `encoding: null` leaves all other bytes unchanged. An explicit ASCII-compatible, line-oriented mbstring encoding validates each line and converts it to UTF-8. Invalid bytes raise `UnexpectedValueException`. For UTF-16, supply a factory that opens a stream already converted to UTF-8.
- `maxLineBytes` for text and `maxRecordBytes` for CSV default to unlimited. Limits count source bytes before conversion, including line endings and any BOM. Exceeding a limit throws `LengthException`. Opening or reading a stream can throw `RuntimeException`.
- Memory usage depends on the largest line or CSV record and downstream operations. `take(0)` never opens a file. `remember()` may keep a partially read stream open.

## Creating and repeating a sequence

```php
$source = (function () { yield 10; yield 20; })();
$rows = LazyCollection::make($source)->take(2)->remember();
return [$rows->first(), $rows->all()];
// => [10, [10, 20]]
```

- `new LazyCollection($source)` and `LazyCollection::make($source)` accept an iterable or a closure returning an iterable. A factory must supply a fresh iterable for each pass. Arrays replay. Other iterators follow their own rewind rules.
- A directly supplied `Generator` is one-shot. A second traversal throws `LogicException`, even after a short read such as `first()`. A zero-length `take(0)` leaves it untouched.
- `range($from, $to, $step = 1)` includes reachable endpoints, counts down automatically and requires a positive integer step.
- `$collection->lazy()` takes a shallow snapshot of existing items and defers later operations. Start with `LazyCollection::make` to avoid loading the source into memory. `collect()` materializes the sequence with its wildcard and delimiter.
- `remember()` caches only consumed records and replays them by position, including repeated keys. Call it **before** the first read. Readers share one cursor, cached values and any exception at the point where it occurred. A partial read can keep the underlying resource open until the buffer is exhausted or released.

## Operations

| Methods | Behavior |
|---|---|
| [`compact` / `compactRecursive`](reference/cleaning.md#compact) | Drop nulls as records arrive. Recursive cleanup works on one record at a time. |
| [`defaults` / `defaultsRecursive`](reference/cleaning.md#defaults) | Apply defaults by source key. The finite fallback is cached on first use. Unseen keys are emitted after the source ends. |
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

Run `composer bench:lazy` in a source checkout to stream one million synthetic records with a 32 MiB PHP memory limit. The [script](https://github.com/chipslays/collection/blob/main/benchmarks/lazy.php) verifies the read count and checksum. Use `php -d memory_limit=32M benchmarks/lazy.php 100000 250` to change the input and batch sizes.
