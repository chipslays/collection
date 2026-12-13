# Lazy collections

[Documentation](README.md)

Available since **2.1.0**.

Use `Collection\LazyCollection` when a source may be large, expensive or infinite. Use [lines()](#lines) for text and NDJSON, [csv()](#csv) for delimited files or [make()](#creating-and-repeating-a-sequence) for a custom generator. The source opens on demand.

```php
use Collection\LazyCollection;

$orders = LazyCollection::lines('orders.ndjson', skipEmpty: true)
    ->map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR));

$orders->where('paid')
    ->remapStrict(['id' => 'order.id', 'total' => 'amount'])
    ->cast(['total' => 'strict_int'])
    ->chunk(500, preserveKeys: false)
    ->each(fn ($batch) => saveBatch($batch->all()));
```

Here `saveBatch` is the application's storage callback. Each batch is an ordinary `Collection`. Returning `false` from `each` stops consumption. Use a generator with `try/finally` if your source needs explicit cleanup.

## Reading files

Both readers accept a path, an open PHP stream or a closure that opens a fresh readable stream. Paths and factories open on each pass and close when iteration finishes, stops early or throws. A stream passed directly belongs to the caller. Reading starts at its current position. Rewind it yourself before another pass if it is seekable.

```php
$rows = LazyCollection::csv(fn () => fopen('orders.csv', 'rb'));
$preview = $rows->take(5)->all();
$total = $rows->count(); // a fresh pass over the whole file
```

Both readers accept LF and CRLF, including files with no final newline. Keys start at zero by default. With `lineNumbers: true` keys start at one and report physical lines relative to the beginning of this pass. For a multiline CSV record the key is its **first** line. Call `values()` before exporting numbered rows as a JSON list.

### lines()

```php
$errors = LazyCollection::lines(
    'app.log',
    skipEmpty: true,
    trim: true,
    lineNumbers: true,
    comment: '#',
    maxLineBytes: 65536,
)->filter(fn ($line) => str_contains($line, 'ERROR'))->take(20)->all();
```

Default behavior removes the line ending and preserves empty lines, spaces and the string `'0'`. `trim: true` trims the content before testing `skipEmpty` and `comment`. `keepLineEndings: true` appends the original ending to the resulting text. The last line has no ending appended if it had none in the source.

### csv()

```php
$users = LazyCollection::csv(
    'users.csv',
    delimiter: ';',
    header: fn ($names) => array_map('strtolower', $names),
    trim: true,
    encoding: 'Windows-1251',
    comment: '#',
    lineNumbers: true,
)->cast('active', 'strict_bool')->where('active');
```

`csv('users.csv')` uses the first non-skipped record as column names. It returns associative arrays of strings. Empty fields stay `''`, leading zeros are preserved and duplicate or blank column names raise `Collection\Exceptions\CsvException`. Use `cast()` to opt into type conversion.

```php
// Keep every record with numeric columns.
LazyCollection::csv('data.csv', header: false);

// Read a headerless TSV with explicit names.
LazyCollection::csv('data.tsv', delimiter: "\t", header: ['id', 'email']);

// Replace a one-line header with custom names.
LazyCollection::csv('data.csv', skip: 1, header: ['id', 'email']);
```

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

#### Handling uneven records

With headers enabled the default is to throw `CsvException` if a row is short or long. Inspect `startLine`, `expectedColumns` and `actualColumns`. Use `'skip'` to omit uneven records or `'pad'` to fill missing trailing fields with `null`. Padding still rejects extra fields. With `header: false`, rows may have different widths.

```php
$rows = LazyCollection::csv('users.csv', onMismatch: function ($fields, $names, $line) {
    // Drop an extra trailing empty column in this export.
    if (count($fields) === count($names) + 1 && end($fields) === '') {
        return array_slice($fields, 0, -1);
    }

    throw new UnexpectedValueException("Check source line {$line}");
});
```

The callback receives a positional field list, column names and starting line. Return a list of the expected length containing strings or nulls, or return `null` to skip that record. Invalid quoting always throws, even with `onMismatch: 'skip'`, because later record boundaries may be ambiguous.

### Shared options

- `skip: 0` discards a number of physical lines before parsing, including any preamble. Use it only at a record boundary. Use `->skip(n)` after the reader to skip parsed data rows.
- `comment: null` disables comments. A non-empty prefix ignores matching lines between records. With trimming enabled, indentation can precede the prefix.
- `stripBom: true` removes an initial UTF-8 BOM. `encoding: null` leaves all other bytes unchanged. An explicit ASCII-compatible, line-oriented mbstring encoding validates each line and converts it to UTF-8. Invalid bytes raise `UnexpectedValueException`. For UTF-16, supply a factory that opens a stream already converted to UTF-8.
- `maxLineBytes` for text and `maxRecordBytes` for CSV default to unlimited. Limits count source bytes before conversion, including line endings and any BOM. Exceeding a limit throws `LengthException`. Opening or reading a stream can throw `RuntimeException`.
- Memory usage depends on the largest line or CSV record and downstream operations. `take(0)` never opens a file. `remember()` may keep a partially read stream open.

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
