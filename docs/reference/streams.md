# LazyCollection reference

[All methods](../methods.md) · [Guide](../lazy.md) · [Running examples](../getting-started.md#running-examples)

## __construct()

**LazyCollection** · Lazy · Since 2.1.0

Wrap an iterable or factory. A generator instance is single-use. A factory can create a fresh iterator on each pass.

```text
__construct(Traversable|Closure|array $source = [], string $wildcard = '*', string $delimiter = '.')
```

```php
return (new LazyCollection([1, 2]))->all();
// => [1, 2]
```

See also · [Collection.__construct()](creation.md#__construct) · [LazyCollection.make()](streams.md#make)

## make()

**LazyCollection** · Lazy · Since 2.1.0

Build a stream from a source or factory. The factory runs when iteration begins.

```text
static make(Traversable|Closure|array $source = [], string $wildcard = '*', string $delimiter = '.'): self
```

```php
return LazyCollection::make(function () { yield 1; yield 2; })->all();
// => [1, 2]
```

See also · [Collection.make()](creation.md#make) · [LazyCollection.__construct()](streams.md#__construct)

## lines()

**LazyCollection** · Lazy · Since 2.1.0

Read a file, borrowed stream or factory that opens a fresh stream.

See [line endings, comments and byte limits](../lazy.md#lines).

```text
static lines(mixed $source, bool $skipEmpty = false, bool $trim = false, int $skip = 0, bool $keepLineEndings = false, bool $lineNumbers = false, ?string $comment = NULL, ?string $encoding = NULL, bool $stripBom = true, ?int $maxLineBytes = NULL): self
```

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "A\n\nB");
rewind($file);
return LazyCollection::lines($file, skipEmpty: true, lineNumbers: true)->all();
// => [1 => 'A', 3 => 'B']
```

### Retain original endings after trimming

```php
$file = fopen('php://temp', 'w+');
fwrite($file, " a \r\n b ");
rewind($file);
return LazyCollection::lines($file, trim: true, keepLineEndings: true)->all();
// => ['a\r\n', 'b']
```

### Reopen a stream for each pass

```php
$rows = LazyCollection::lines(function () {
    $file = fopen('php://temp', 'w+');
    fwrite($file, "first\nsecond");
    rewind($file);
    return $file;
});
return [$rows->first(), $rows->count()];
// => ['first', 2]
```

See also · [LazyCollection.csv()](streams.md#csv)

## csv()

**LazyCollection** · Lazy · Since 2.1.0

Stream delimited records, using the first record as column names by default.

See [headers, quoting and recovery](../lazy.md#csv).

```text
static csv(mixed $source, Closure|array|bool $header = true, string $delimiter = ',', string $enclosure = '"', string $escape = '', bool $skipEmpty = true, bool $trim = false, int $skip = 0, bool $lineNumbers = false, ?string $comment = NULL, ?string $encoding = NULL, bool $stripBom = true, Closure|string $onMismatch = 'throw', ?int $maxRecordBytes = NULL, string $wildcard = '*', string $pathDelimiter = '.'): self
```

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "id;name\n01;Ada");
rewind($file);
return LazyCollection::csv($file, delimiter: ';')->all();
// => [['id' => '01', 'name' => 'Ada']]
```

### Read positional columns without interpreting a header

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "01,Ada\n02,Zoe");
rewind($file);
return LazyCollection::csv($file, header: false)->all();
// => [['01', 'Ada'], ['02', 'Zoe']]
```

### Skip a preamble and trim quoted fields

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "Export\nid,name\n7,\" Ada \"");
rewind($file);
return LazyCollection::csv($file, skip: 1, trim: true)->all();
// => [['id' => '7', 'name' => 'Ada']]
```

See also · [LazyCollection.lines()](streams.md#lines)

## range()

**LazyCollection** · Lazy · Since 2.1.0

Yield integers on demand. Limit a large range with `take()` before collecting it.

```text
static range(int $from, int $to, int $step = 1): self
```

```php
return LazyCollection::range(2, 8, 2)->all();
// => [2, 4, 6, 8]
```

### Limit a descending sequence

```php
return LazyCollection::range(100, 1, 5)->take(2)->all();
// => [100, 95]
```

See also · [Collection.range()](creation.md#range)

## getIterator()

**LazyCollection** · Lazy · Since 2.1.0

Iterate the source, preserving each yielded key. A factory opens a new source for each traversal.

```text
getIterator(): Generator
```

```php
return iterator_to_array(LazyCollection::make(['a' => 2])->getIterator());
// => ['a' => 2]
```

See also · [Collection.getIterator()](iteration.md#getiterator)

## remember()

**LazyCollection** · Lazy · Since 2.1.0

Cache the consumed prefix so later iterators can replay it. Memory grows with the number of items read.

```text
remember(): self
```

```php
$rows = LazyCollection::make(function () { yield 1; yield 2; })->remember();
return [$rows->first(), $rows->all()];
// => [1, [1, 2]]
```

See also · [LazyCollection.make()](streams.md#make)

## compact()

**LazyCollection** · Lazy · Since 2.1.0

Remove only top-level nulls. Keys and all other values survive, including false, zero and empty strings.

```text
compact(): self
```

```php
return LazyCollection::make(['a' => null, 'b' => [null, 0], 'c' => false])->compact()->all();
// => ['b' => [null, 0], 'c' => false]
```

See also · [Collection.compact()](cleaning.md#compact) · [LazyCollection.compactRecursive()](streams.md#compactrecursive) · [LazyCollection.filter()](streams.md#filter)

## compactRecursive()

**LazyCollection** · Lazy · Since 2.1.0

Remove nulls inside nested arrays and collections too. Numeric gaps and newly empty containers remain.

```text
compactRecursive(): self
```

```php
return LazyCollection::make(['a' => null, 'b' => [null, 0], 'c' => false])->compactRecursive()->all();
// => ['b' => [1 => 0], 'c' => false]
```

See also · [Collection.compactRecursive()](cleaning.md#compactrecursive) · [LazyCollection.compact()](streams.md#compact) · [LazyCollection.filter()](streams.md#filter)

## defaults()

**LazyCollection** · Lazy · Since 2.1.0

Cache a finite set of defaults on first use. Unseen keys appear only after the source ends.

```text
defaults(iterable $defaults): self
```

```php
return LazyCollection::make(['ui' => ['theme' => null]])->defaults(['ui' => ['theme' => 'dark', 'size' => 2]])->all();
// => ['ui' => ['theme' => null]]
```

See also · [Collection.defaults()](cleaning.md#defaults) · [LazyCollection.defaultsRecursive()](streams.md#defaultsrecursive)

## defaultsRecursive()

**LazyCollection** · Lazy · Since 2.1.0

Fill gaps in nested arrays and collections. Existing scalar values, including explicit nulls, win over defaults.

```text
defaultsRecursive(iterable $defaults): self
```

```php
return LazyCollection::make(['ui' => ['theme' => null]])->defaultsRecursive(['ui' => ['theme' => 'dark', 'size' => 2]])->all();
// => ['ui' => ['theme' => null, 'size' => 2]]
```

See also · [Collection.defaultsRecursive()](cleaning.md#defaultsrecursive) · [LazyCollection.defaults()](streams.md#defaults)

## expand()

**LazyCollection** · Lazy · Since 2.1.0

Emit one copy of each row per child at a single path.

Set `preserveEmpty: true` to keep a parent with no children. Only a single child path can be expanded.

```text
expand(Path|array|string|int $path, bool $preserveEmpty = false): self
```

```php
return LazyCollection::make([['id' => 7, 'tags' => ['a', 'b']]])->expand('tags')->all();
// => [['id' => 7, 'tags' => 'a'], ['id' => 7, 'tags' => 'b']]
```

See also · [Collection.expand()](cleaning.md#expand) · [LazyCollection.flatMap()](streams.md#flatmap)

## map()

**LazyCollection** · Lazy · Since 2.1.0

Map every item with `$callback`(`$item`, `$key`), keys preserved. Built-in functions receive only the value: map('trim') is safe.

```text
map(callable $callback): self
```

```php
return LazyCollection::make([3 => 2])->map(fn ($n, $key) => $n * $key)->all();
// => [3 => 6]
```

See also · [Collection.map()](mapping.md#map) · [LazyCollection.each()](streams.md#each)

## flatMap()

**LazyCollection** · Lazy · Since 2.1.0

Map and collapse one level.

```text
flatMap(callable $callback): self
```

```php
return LazyCollection::make([2, 3])->flatMap(fn ($n) => [$n, -$n])->all();
// => [2, -2, 3, -3]
```

See also · [Collection.flatMap()](mapping.md#flatmap) · [LazyCollection.collapse()](streams.md#collapse)

## filterMap()

**LazyCollection** · Lazy · Since 2.1.0

Map and drop null/false results in one pass (keys preserved).

```text
filterMap(callable $callback): self
```

```php
return LazyCollection::make([0, 1, 2])->filterMap(fn ($n) => $n === 1 ? null : $n * 2)->all();
// => [0 => 0, 2 => 4]
```

See also · [Collection.filterMap()](mapping.md#filtermap) · [LazyCollection.filter()](streams.md#filter) · [LazyCollection.map()](streams.md#map)

## collapse()

**LazyCollection** · Lazy · Since 2.1.0

Yield values from each nested iterable with fresh numeric keys. A non-iterable group throws `UnexpectedValueException`.

```text
collapse(): self
```

```php
return LazyCollection::make([['a' => 1], ['b' => 2]])->collapse()->all();
// => [1, 2]
```

See also · [Collection.collapse()](structure.md#collapse) · [LazyCollection.flatMap()](streams.md#flatmap)

## values()

**LazyCollection** · Lazy · Since 2.1.0

Re-index the collection with consecutive integer keys.

Reindex after filtering when the output must encode as a JSON list.

```text
values(): self
```

```php
return LazyCollection::make([5 => 'a'])->values()->all();
// => ['a']
```

See also · [Collection.values()](reading.md#values) · [LazyCollection.keys()](streams.md#keys) · [LazyCollection.all()](streams.md#all)

## keys()

**LazyCollection** · Lazy · Since 2.1.0

Yield each source key as a value, including repeated keys.

```text
keys(): self
```

```php
return LazyCollection::make(['a' => 2])->keys()->all();
// => ['a']
```

See also · [Collection.keys()](reading.md#keys) · [LazyCollection.values()](streams.md#values) · [LazyCollection.all()](streams.md#all)

## keyBy()

**LazyCollection** · Lazy · Since 2.1.0

Yield rows with keys from a field or callback. Repeated keys survive iteration. Conversion to an array keeps only the last row for each key.

Use `keyByOrFail()` on eager input when a duplicate is an error.

```text
keyBy(mixed $keyBy): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->keyBy('id')->all();
// => [1 => ['id' => 1, 'name' => 'Zoe'], 2 => ['id' => 2, 'name' => 'Ada']]
```

### Observe repeated keys before materialization

```php
$rows = LazyCollection::make([['id' => 1], ['id' => 1]])->keyBy('id');
return [$rows->count(), count($rows->all())];
// => [2, 1]
```

See also · [Collection.keyBy()](grouping.md#keyby)

## pluck()

**LazyCollection** · Lazy · Since 2.1.0

Values at a path (or callback) across all items. Missing paths give null.

Without a key selector the result is a list. A key selector can overwrite earlier values when materialized.

```text
pluck(mixed $value, mixed $key = NULL): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->pluck('name', 'id')->all();
// => [1 => 'Zoe', 2 => 'Ada']
```

See also · [Collection.pluck()](mapping.md#pluck)

## mapPath()

**LazyCollection** · Lazy · Since 2.1.0

Transform the value(s) at `$path` inside every item, leaving the rest intact. Wildcards apply the callback to each match. The callback receives (`$value`, `$itemKey`). Objects on the path are cloned, never mutated.

Use `Path::of('unit.price')` for a literal dotted column. Missing fields are left untouched.

```text
mapPath(Path|array|string|int $path, callable $callback): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->mapPath('name', strtoupper(...))->all();
// => [['id' => 1, 'name' => 'ZOE'], ['id' => 2, 'name' => 'ADA']]
```

See also · [Collection.mapPath()](mapping.md#mappath) · [LazyCollection.cast()](streams.md#cast)

## cast()

**LazyCollection** · Lazy · Since 2.1.0

Convert matching fields in each row. Chain casters in an array to apply them in order. Missing fields are skipped. Named casters preserve nulls.

See [supported types and caster precedence](../reshaping.md#cast).

```text
cast(Path|array|string|int $casts, mixed $caster = NULL): self
```

```php
return LazyCollection::make([['qty' => '03']])->cast('qty', 'int')->all();
// => [['qty' => 3]]
```

See also · [Collection.cast()](reshaping.md#cast) · [LazyCollection.map()](streams.md#map)

## remap()

**LazyCollection** · Lazy · Since 2.1.0

Build a new structure for every item from [target path => source]. A source is a path (wildcards and `**` allowed), a list of literal segments, or a callback fn(`$item`, `$key`). Missing sources give null. Target paths are literal: dots create nesting, the wildcard has no meaning.

```text
remap(array $map): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->remap(['profile.label' => 'name'])->all();
// => [['profile' => ['label' => 'Zoe']], ['profile' => ['label' => 'Ada']]]
```

See also · [Collection.remap()](reshaping.md#remap) · [LazyCollection.remapStrict()](streams.md#remapstrict)

## remapStrict()

**LazyCollection** · Lazy · Since 2.1.0

Build each row from required sources. Missing fields fail. Overlapping targets such as `x` and `x.y` raise `InvalidArgumentException` before mapping.

A missing source path raises `ItemNotFoundException`. An explicit null is a value.

```text
remapStrict(array $map): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->remapStrict(['profile.label' => 'name'])->all();
// => [['profile' => ['label' => 'Zoe']], ['profile' => ['label' => 'Ada']]]
```

See also · [Collection.remapStrict()](reshaping.md#remapstrict) · [LazyCollection.remap()](streams.md#remap)

## filter()

**LazyCollection** · Lazy · Since 2.1.0

Keep items passing the test. Without arguments removes falsy items. Same arguments as where(), except that ('path', `$value`) compares strictly (===). Use where() for Laravel's loose comparison.

The surviving rows retain their keys. Call `values()` before emitting a JSON list.

```text
filter(mixed $callback = NULL, mixed $operator = NULL, mixed $value = NULL): self
```

```php
return LazyCollection::make([1, 2, 3])->filter(fn ($n) => $n % 2 === 1)->all();
// => [0 => 1, 2 => 3]
```

See also · [Collection.filter()](filtering.md#filter) · [LazyCollection.filterMap()](streams.md#filtermap) · [LazyCollection.map()](streams.md#map)

## reject()

**LazyCollection** · Lazy · Since 2.1.0

Remove items passing the test. Without arguments removes truthy items.

```text
reject(mixed $callback = NULL, mixed $operator = NULL, mixed $value = NULL): self
```

```php
return LazyCollection::make([1, 2, 3])->reject(fn ($n) => $n % 2 === 1)->all();
// => [1 => 2]
```

See also · [Collection.reject()](filtering.md#reject) · [LazyCollection.filter()](streams.md#filter)

## where()

**LazyCollection** · Lazy · Since 2.1.0

Keep items matching a where()-style condition.

Two arguments use loose comparison. Pass `===` as the operator for strict comparison.

```text
where(mixed $key, mixed $operator = NULL, mixed $value = NULL): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->where('id', '>', 1)->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

See also · [Collection.where()](filtering.md#where) · [LazyCollection.whereStrict()](streams.md#wherestrict) · [LazyCollection.whereHas()](streams.md#wherehas)

## whereStrict()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` is strictly equal (===) to `$value`.

```text
whereStrict(mixed $key, mixed $value): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereStrict('id', '1')->all();
// => []
```

See also · [Collection.whereStrict()](filtering.md#wherestrict) · [LazyCollection.where()](streams.md#where) · [LazyCollection.whereHas()](streams.md#wherehas)

## whereHas()

**LazyCollection** · Lazy · Since 2.1.0

Keep parents whose nested collection passes a query or contains a matching child.

For example, `whereHas('orders', 'paid', true)` keeps a parent if any order is paid.

```text
whereHas(Path|array|string|int $path, mixed ...$condition): self
```

```php
return LazyCollection::make([['tags' => ['a']], ['tags' => []]])->whereHas('tags.*')->all();
// => [['tags' => ['a']]]
```

See also · [Collection.whereHas()](filtering.md#wherehas) · [LazyCollection.where()](streams.md#where) · [LazyCollection.whereStrict()](streams.md#wherestrict)

## whereNull()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` is null or missing. Without `$key`, items that are null.

Chain `wherePresent()` first to exclude absent fields.

```text
whereNull(mixed $key = NULL): self
```

```php
return LazyCollection::make([['x' => null], [], ['x' => 0]])->whereNull('x')->all();
// => [['x' => null], []]
```

See also · [Collection.whereNull()](filtering.md#wherenull) · [LazyCollection.wherePresent()](streams.md#wherepresent) · [LazyCollection.whereMissing()](streams.md#wheremissing) · [LazyCollection.whereNotNull()](streams.md#wherenotnull)

## whereNotNull()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` exists and is not null.

```text
whereNotNull(mixed $key = NULL): self
```

```php
return LazyCollection::make([['x' => null], [], ['x' => 0]])->whereNotNull('x')->all();
// => [2 => ['x' => 0]]
```

See also · [Collection.whereNotNull()](filtering.md#wherenotnull) · [LazyCollection.wherePresent()](streams.md#wherepresent) · [LazyCollection.whereMissing()](streams.md#wheremissing) · [LazyCollection.whereNull()](streams.md#wherenull)

## wherePresent()

**LazyCollection** · Lazy · Since 2.1.0

Keep rows with at least one match, including explicit nulls.

```text
wherePresent(Path|array|string|int $path): self
```

```php
return LazyCollection::make([['x' => null], [], ['x' => 0]])->wherePresent('x')->all();
// => [0 => ['x' => null], 2 => ['x' => 0]]
```

See also · [Collection.wherePresent()](filtering.md#wherepresent) · [LazyCollection.whereMissing()](streams.md#wheremissing) · [LazyCollection.whereNull()](streams.md#wherenull) · [LazyCollection.whereNotNull()](streams.md#wherenotnull)

## whereMissing()

**LazyCollection** · Lazy · Since 2.1.0

Keep rows without a match.

```text
whereMissing(Path|array|string|int $path): self
```

```php
return LazyCollection::make([['x' => null], [], ['x' => 0]])->whereMissing('x')->all();
// => [1 => []]
```

See also · [Collection.whereMissing()](filtering.md#wheremissing) · [LazyCollection.wherePresent()](streams.md#wherepresent) · [LazyCollection.whereNull()](streams.md#wherenull) · [LazyCollection.whereNotNull()](streams.md#wherenotnull)

## whereIn()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` is in `$values` (loose by default).

```text
whereIn(mixed $key, iterable $values, bool $strict = false): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereIn('id', ['1', 2])->all();
// => [['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']]
```

See also · [Collection.whereIn()](filtering.md#wherein) · [LazyCollection.whereInStrict()](streams.md#whereinstrict) · [LazyCollection.whereNotIn()](streams.md#wherenotin) · [LazyCollection.whereNotInStrict()](streams.md#wherenotinstrict)

## whereInStrict()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` is in `$values`, compared strictly.

```text
whereInStrict(mixed $key, iterable $values): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereInStrict('id', ['1', 2])->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

See also · [Collection.whereInStrict()](filtering.md#whereinstrict) · [LazyCollection.whereIn()](streams.md#wherein) · [LazyCollection.whereNotIn()](streams.md#wherenotin) · [LazyCollection.whereNotInStrict()](streams.md#wherenotinstrict)

## whereNotIn()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` is not in `$values` (loose by default).

```text
whereNotIn(mixed $key, iterable $values, bool $strict = false): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereNotIn('id', ['1', 2])->all();
// => []
```

See also · [Collection.whereNotIn()](filtering.md#wherenotin) · [LazyCollection.whereIn()](streams.md#wherein) · [LazyCollection.whereInStrict()](streams.md#whereinstrict) · [LazyCollection.whereNotInStrict()](streams.md#wherenotinstrict)

## whereNotInStrict()

**LazyCollection** · Lazy · Since 2.1.0

Keep items whose value at `$key` is not in `$values`, compared strictly.

```text
whereNotInStrict(mixed $key, iterable $values): self
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereNotInStrict('id', ['1', 2])->all();
// => [['id' => 1, 'name' => 'Zoe']]
```

See also · [Collection.whereNotInStrict()](filtering.md#wherenotinstrict) · [LazyCollection.whereIn()](streams.md#wherein) · [LazyCollection.whereInStrict()](streams.md#whereinstrict) · [LazyCollection.whereNotIn()](streams.md#wherenotin)

## unique()

**LazyCollection** · Lazy · Since 2.1.0

Yield the first item for each distinct identity. The set of seen identities grows with the number of distinct values.

```text
unique(mixed $key = NULL, bool $strict = false): self
```

```php
return LazyCollection::make([1, '1', 1])->unique()->all();
// => [1]
```

See also · [Collection.unique()](grouping.md#unique) · [LazyCollection.uniqueStrict()](streams.md#uniquestrict)

## uniqueStrict()

**LazyCollection** · Lazy · Since 2.1.0

unique() with strict comparison.

The first occurrence wins. Later items with the same typed identity are skipped.

```text
uniqueStrict(mixed $key = NULL): self
```

```php
return LazyCollection::make([1, '1', 1])->uniqueStrict()->all();
// => [1, '1']
```

See also · [Collection.uniqueStrict()](grouping.md#uniquestrict) · [LazyCollection.unique()](streams.md#unique)

## take()

**LazyCollection** · Lazy · Since 2.1.0

Limit demand to the first items. Use a non-negative limit.

Taking zero items produces an empty result.

```text
take(int $limit): self
```

```php
return LazyCollection::make([1, 2, 3])->take(2)->all();
// => [1, 2]
```

See also · [Collection.take()](slicing.md#take) · [LazyCollection.skip()](streams.md#skip)

## skip()

**LazyCollection** · Lazy · Since 2.1.0

Discard a prefix before yielding the rest. Use a non-negative count.

```text
skip(int $count): self
```

```php
return LazyCollection::make([1, 2, 3])->skip(2)->all();
// => [2 => 3]
```

See also · [Collection.skip()](slicing.md#skip) · [LazyCollection.take()](streams.md#take)

## takeUntil()

**LazyCollection** · Lazy · Since 2.1.0

Items before the first one equal to `$value` (strict) or passing a callable.

```text
takeUntil(mixed $value): self
```

```php
return LazyCollection::make([1, 2, 3, 1])->takeUntil(fn ($n) => $n === 3)->all();
// => [1, 2]
```

See also · [Collection.takeUntil()](slicing.md#takeuntil) · [LazyCollection.takeWhile()](streams.md#takewhile) · [LazyCollection.skipUntil()](streams.md#skipuntil) · [LazyCollection.skipWhile()](streams.md#skipwhile)

## takeWhile()

**LazyCollection** · Lazy · Since 2.1.0

Items while they are equal to `$value` (strict) or pass a callable.

```text
takeWhile(mixed $value): self
```

```php
return LazyCollection::make([1, 2, 3, 1])->takeWhile(fn ($n) => $n < 3)->all();
// => [1, 2]
```

See also · [Collection.takeWhile()](slicing.md#takewhile) · [LazyCollection.takeUntil()](streams.md#takeuntil) · [LazyCollection.skipUntil()](streams.md#skipuntil) · [LazyCollection.skipWhile()](streams.md#skipwhile)

## skipUntil()

**LazyCollection** · Lazy · Since 2.1.0

Items from the first one equal to `$value` (strict) or passing a callable.

```text
skipUntil(mixed $value): self
```

```php
return LazyCollection::make([1, 2, 3, 1])->skipUntil(fn ($n) => $n === 3)->all();
// => [2 => 3, 3 => 1]
```

See also · [Collection.skipUntil()](slicing.md#skipuntil) · [LazyCollection.takeUntil()](streams.md#takeuntil) · [LazyCollection.takeWhile()](streams.md#takewhile) · [LazyCollection.skipWhile()](streams.md#skipwhile)

## skipWhile()

**LazyCollection** · Lazy · Since 2.1.0

Items after the leading run equal to `$value` (strict) or passing a callable.

```text
skipWhile(mixed $value): self
```

```php
return LazyCollection::make([1, 2, 3, 1])->skipWhile(fn ($n) => $n < 3)->all();
// => [2 => 3, 3 => 1]
```

See also · [Collection.skipWhile()](slicing.md#skipwhile) · [LazyCollection.takeUntil()](streams.md#takeuntil) · [LazyCollection.takeWhile()](streams.md#takewhile) · [LazyCollection.skipUntil()](streams.md#skipuntil)

## chunk()

**LazyCollection** · Lazy · Since 2.1.0

Yield eager batches of at most the specified size. Use `preserveKeys: false` if keys repeat. Size must be positive.

The final batch may be smaller than the requested size.

```text
chunk(int $size, bool $preserveKeys = true): self
```

```php
return LazyCollection::make([1, 2, 3])->chunk(2)->all();
// => [[1, 2], [2 => 3]]
```

### Avoid collisions from repeated keys

```php
$rows = LazyCollection::make(function () { yield 0 => 'a'; yield 0 => 'b'; });
return $rows->chunk(2, preserveKeys: false)->first()->all();
// => ['a', 'b']
```

See also · [Collection.chunk()](slicing.md#chunk) · [LazyCollection.sliding()](streams.md#sliding)

## sliding()

**LazyCollection** · Lazy · Since 2.1.0

Yield complete windows with fresh positions. Both size and step must be positive. Memory depends on window size.

```text
sliding(int $size = 2, int $step = 1): self
```

```php
return LazyCollection::make([1, 2, 3])->sliding(2)->all();
// => [[1, 2], [2, 3]]
```

See also · [Collection.sliding()](slicing.md#sliding) · [LazyCollection.chunk()](streams.md#chunk)

## tapEach()

**LazyCollection** · Lazy · Since 2.1.0

Observe each item as it passes downstream. Unlike `each()`, this does no work until a consumer asks for data.

```text
tapEach(callable $callback): self
```

```php
$log = new ArrayObject();
LazyCollection::range(1, 5)->tapEach(fn ($v) => $log->append($v))->take(2)->all();
return $log->getArrayCopy();
// => [1, 2]
```

### Observe only records requested downstream

```php
$log = new ArrayObject();
$stream = LazyCollection::make(['a' => 3, 'b' => 4])
    ->tapEach(fn ($v, $key) => $log->append($key));
$before = $log->count();
$stream->first();
return [$before, $log->getArrayCopy()];
// => [0, ['a']]
```

See also · [LazyCollection.each()](streams.md#each)

## each()

**LazyCollection** · Terminal · Since 2.1.0

Consume immediately. Return false from the callback to stop. The returned stream may already be exhausted.

Returning false from the callback stops iteration.

```text
each(callable $callback): self
```

```php
$seen = [];
LazyCollection::make([1, 2, 3])->each(function ($n) use (&$seen) {
    $seen[] = $n;
    return $n < 2;
});
return $seen;
// => [1, 2]
```

See also · [Collection.each()](mapping.md#each) · [LazyCollection.map()](streams.md#map)

## first()

**LazyCollection** · Terminal · Since 2.1.0

First item, or the first passing `$callback`. `$default` may be a Closure.

Prefer `firstOrFail()` when an empty result should interrupt the pipeline.

```text
first(?callable $callback = NULL, mixed $default = NULL): mixed
```

```php
return LazyCollection::make([1, 2, 3, 4])->first(fn ($n) => $n > 2);
// => 3
```

See also · [Collection.first()](finding.md#first) · [LazyCollection.firstOrFail()](streams.md#firstorfail) · [LazyCollection.firstWhere()](streams.md#firstwhere)

## last()

**LazyCollection** · Terminal · Since 2.1.0

Last item, or the last passing `$callback`. `$default` may be a Closure.

```text
last(?callable $callback = NULL, mixed $default = NULL): mixed
```

```php
return LazyCollection::make([1, 2, 3, 4])->last(fn ($n) => $n > 2);
// => 4
```

See also · [Collection.last()](finding.md#last) · [LazyCollection.first()](streams.md#first)

## firstOrFail()

**LazyCollection** · Terminal · Since 2.1.0

Return the first matching item. Throw `ItemNotFoundException` if none match.

```text
firstOrFail(mixed $key = NULL, mixed $operator = NULL, mixed $value = NULL): mixed
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->firstOrFail('id', 2);
// => ['id' => 2, 'name' => 'Ada']
```

See also · [Collection.firstOrFail()](finding.md#firstorfail) · [LazyCollection.first()](streams.md#first) · [LazyCollection.firstWhere()](streams.md#firstwhere)

## firstWhere()

**LazyCollection** · Terminal · Since 2.1.0

First item matching where()-style arguments, or null.

The two-argument form compares loosely. Use an explicit operator when types matter.

```text
firstWhere(mixed $key, mixed $operator = NULL, mixed $value = NULL): mixed
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->firstWhere('id', '>', 1);
// => ['id' => 2, 'name' => 'Ada']
```

See also · [Collection.firstWhere()](filtering.md#firstwhere) · [LazyCollection.first()](streams.md#first) · [LazyCollection.firstOrFail()](streams.md#firstorfail)

## isEmpty()

**LazyCollection** · Terminal · Since 2.1.0

Whether the collection has no items.

```text
isEmpty(): bool
```

```php
return LazyCollection::make([])->isEmpty();
// => true
```

See also · [Collection.isEmpty()](reading.md#isempty) · [LazyCollection.count()](streams.md#count) · [LazyCollection.isNotEmpty()](streams.md#isnotempty)

## isNotEmpty()

**LazyCollection** · Terminal · Since 2.1.0

Whether the collection has at least one item.

```text
isNotEmpty(): bool
```

```php
return LazyCollection::make([null])->isNotEmpty();
// => true
```

See also · [Collection.isNotEmpty()](reading.md#isnotempty) · [LazyCollection.count()](streams.md#count) · [LazyCollection.isEmpty()](streams.md#isempty)

## contains()

**LazyCollection** · Terminal · Since 2.1.0

Whether the collection contains a value, a passing item, or a matching path. One argument: callable -> any item passes. Otherwise loose in_array(). Two or three arguments: where()-style condition.

```text
contains(mixed $key, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return LazyCollection::make([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->contains('id', '1');
// => true
```

See also · [Collection.contains()](finding.md#contains)

## every()

**LazyCollection** · Terminal · Since 2.1.0

Whether every item passes the test. True for an empty collection.

```text
every(mixed $key, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return LazyCollection::make([1, 2])->every(fn ($n) => $n > 0);
// => true
```

See also · [Collection.every()](finding.md#every) · [LazyCollection.contains()](streams.md#contains)

## reduce()

**LazyCollection** · Terminal · Since 2.1.0

Reduce to a single value with `$callback`(`$carry`, `$item`, `$key`).

Empty input returns the initial value.

```text
reduce(callable $callback, mixed $initial = NULL): mixed
```

```php
return LazyCollection::make([1, 2])->reduce(fn ($sum, $n) => $sum + $n, 10);
// => 13
```

See also · [Collection.reduce()](mapping.md#reduce)

## count()

**LazyCollection** · Terminal · Since 2.1.0

Consume the sequence and count yielded items, including repeated keys. Never count an unbounded stream.

```text
count(): int
```

```php
return LazyCollection::range(1, 4)->count();
// => 4
```

See also · [Collection.count()](reading.md#count) · [LazyCollection.isEmpty()](streams.md#isempty) · [LazyCollection.isNotEmpty()](streams.md#isnotempty)

## sum()

**LazyCollection** · Terminal · Since 2.1.0

Sum of the values. With a path or callback, sum of the values it returns.

Empty input sums to zero. Use `avg()` for the mean of non-null values.

```text
sum(mixed $callback = NULL): int|float
```

```php
return LazyCollection::make([2, 4, 4, 6])->sum();
// => 16
```

See also · [Collection.sum()](aggregates.md#sum) · [LazyCollection.avg()](streams.md#avg)

## avg()

**LazyCollection** · Terminal · Since 2.1.0

Average of non-null values, or null when there are none.

```text
avg(mixed $callback = NULL): int|float|null
```

```php
return LazyCollection::make([2, 4, 4, 6])->avg();
// => 4
```

See also · [Collection.avg()](aggregates.md#avg) · [LazyCollection.sum()](streams.md#sum)

## min()

**LazyCollection** · Terminal · Since 2.1.0

Smallest non-null value, or null when there are none.

```text
min(mixed $callback = NULL): mixed
```

```php
return LazyCollection::make([2, 4, 4, 6])->min();
// => 2
```

See also · [Collection.min()](aggregates.md#min) · [LazyCollection.max()](streams.md#max)

## max()

**LazyCollection** · Terminal · Since 2.1.0

Largest non-null value, or null when there are none.

```text
max(mixed $callback = NULL): mixed
```

```php
return LazyCollection::make([2, 4, 4, 6])->max();
// => 6
```

See also · [Collection.max()](aggregates.md#max) · [LazyCollection.min()](streams.md#min)

## all()

**LazyCollection** · Terminal · Since 2.1.0

Read to exhaustion into an array. Repeated keys overwrite earlier values. Use `values()` first to retain every row.

```text
all(): array
```

```php
return LazyCollection::make([5 => 'a'])->all();
// => [5 => 'a']
```

See also · [Collection.all()](reading.md#all) · [LazyCollection.keys()](streams.md#keys) · [LazyCollection.values()](streams.md#values)

## collect()

**LazyCollection** · Terminal · Since 2.1.0

Consume the entire sequence into an eager Collection. Repeated keys overwrite earlier rows.

```text
collect(): Collection
```

```php
return LazyCollection::range(1, 3)->collect()->reverse()->all();
// => [2 => 3, 1 => 2, 0 => 1]
```

See also · [Collection.collect()](creation.md#collect) · [LazyCollection.make()](streams.md#make)

## toArray()

**LazyCollection** · Terminal · Since 2.1.0

Items as a plain array. Nested collections/Arrayable values are converted too.

```text
toArray(): array
```

```php
return LazyCollection::make(['tags' => LazyCollection::make(['php'])])->toArray();
// => ['tags' => ['php']]
```

See also · [Collection.toArray()](strings.md#toarray) · [LazyCollection.all()](streams.md#all) · [LazyCollection.jsonSerialize()](streams.md#jsonserialize)

## jsonSerialize()

**LazyCollection** · Terminal · Since 2.1.0

Get the data to serialize with json_encode().

```text
jsonSerialize(): array
```

```php
return LazyCollection::make([1, 2])->jsonSerialize();
// => [1, 2]
```

See also · [Collection.jsonSerialize()](strings.md#jsonserialize) · [LazyCollection.toArray()](streams.md#toarray) · [LazyCollection.all()](streams.md#all)

## toJson()

**LazyCollection** · Terminal · Since 2.1.0

Materialize and encode the entire stream. Use `values()` before encoding a JSON list.

```text
toJson(int $flags = 0, int $depth = 512): string
```

```php
return LazyCollection::make([2 => 'Ada'])->toJson();
// => '{"2":"Ada"}'
```

See also · [Collection.toJson()](strings.md#tojson)
