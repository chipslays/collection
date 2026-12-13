# Cookbook

[Docs](README.md) · [How to run examples](getting-started.md#running-examples) · [Method index](methods.md)

Each recipe runs independently after the common bootstrap. File recipes use temporary streams. Replace the stream with a file path for actual imports.

- [API responses](#api-responses)
- [Cleaning and validation](#cleaning-and-validation)
- [Reporting and relationships](#reporting-and-relationships)
- [Files and streams](#files-and-streams)

## API responses

### Read a nested JSON response

Decode a response once. A named wildcard indexes the matches by the API identifier.

```php
$body = '{"users":[{"id":7,"profile":{"name":"Ada"}}]}';
return Collection::fromJson($body)->get('users.*[id].profile.name');
// => [7 => 'Ada']
```

[fromJson()](reference/creation.md#fromjson) · [get()](reference/reading.md#get)

### Return only public fields

Whitelist the response shape. A field added to the database later stays private by default.

```php
$users = collection([7 => ['id' => 7, 'token' => 'private']]);
return $users->select(['id'])->values()->toJson();
// => '[{"id":7}]'
```

[select()](reference/reading.md#select) · [values()](reference/reading.md#values) · [toJson()](reference/strings.md#tojson)

### Rename fields for a client

Target keys go on the left. Dotted targets create nested output.

```php
$rows = collection([['id' => 9, 'display_name' => 'Ada']]);
return $rows->remapStrict(['user.id' => 'id', 'user.label' => 'display_name'])->all();
// => [['user' => ['id' => 9, 'label' => 'Ada']]]
```

[remapStrict()](reference/reshaping.md#remapstrict)

### Keep only parents with a paid order

Use a child condition to filter parents without flattening the orders.

```php
$users = collection([
    ['id' => 1, 'orders' => [['paid' => true]]],
    ['id' => 2, 'orders' => []],
]);
return $users->whereHas('orders', 'paid', true)->pluck('id')->all();
// => [1]
```

[whereHas()](reference/filtering.md#wherehas) · [pluck()](reference/mapping.md#pluck)

### Produce one row per tag

Expand before exporting. Other parent fields travel with each child.

```php
return collection([['sku' => 'A', 'tags' => ['sale', 'new']]])
    ->expand('tags')->all();
// => [['sku' => 'A', 'tags' => 'sale'], ['sku' => 'A', 'tags' => 'new']]
```

[expand()](reference/cleaning.md#expand)

### Extract literal dotted columns

Treat the external field name as one key even if it contains a delimiter.

```php
$rows = collection([['user.id' => 9, 'user' => ['id' => 1]]]);
return $rows->pluck(Path::of('user.id'))->all();
// => [9]
```

[pluck()](reference/mapping.md#pluck) · [Path.of()](reference/selectors.md#of)

## Cleaning and validation

### Clean form input without losing zero

Convert blank strings to null first. A plain filter would also drop valid zero values.

```php
$input = collection(['name' => ' Ada ', 'age' => '0', 'note' => ' ']);
return $input->map(fn ($v) => trim($v) === '' ? null : trim($v))->compact()->all();
// => ['name' => 'Ada', 'age' => '0']
```

[map()](reference/mapping.md#map) · [compact()](reference/cleaning.md#compact)

### Merge configuration defaults

An explicit null can deliberately disable a setting. Fill missing nested keys only.

```php
$config = collection(['mail' => ['sender' => null]]);
return $config->defaultsRecursive(['mail' => ['sender' => 'bot', 'port' => 25]])->all();
// => ['mail' => ['sender' => null, 'port' => 25]]
```

[defaultsRecursive()](reference/cleaning.md#defaultsrecursive)

### Mask tokens before logging

Cover nested credentials without changing the original payload. Whitelist fields for untrusted schemas.

```php
$event = collection(['session' => ['token' => 'abc'], 'id' => 7]);
return $event->redact(['session.token'])->all();
// => ['session' => ['token' => '[REDACTED]'], 'id' => 7]
```

[redact()](reference/cleaning.md#redact)

### Audit two snapshots

Read changes as old and new values. The same report includes added and removed paths.

```php
$before = collection(['profile' => ['name' => 'Ann'], 'age' => 21]);
return $before->diffPaths(['profile' => ['name' => 'Ana']]);
// => ['added' => [], 'removed' => ['age' => 21], 'changed' => ['profile.name' => ['old' => 'Ann', 'new' => 'Ana']]]
```

[diffPaths()](reference/cleaning.md#diffpaths)

### Find records that omitted an email

A deliberate null differs from an omitted field in PATCH requests.

```php
$updates = collection([['id' => 1, 'email' => null], ['id' => 2]]);
return $updates->whereMissing('email')->pluck('id')->all();
// => [2]
```

[whereMissing()](reference/filtering.md#wheremissing) · [pluck()](reference/mapping.md#pluck)

### Reject duplicate identifiers

Fail before a later record can silently replace the first one.

```php
try {
    collection([['id' => 1], ['id' => '1']])->keyByOrFail('id');
} catch (InvalidArgumentException $error) {
    return 'duplicate';
}
// => 'duplicate'
```

[keyByOrFail()](reference/grouping.md#keybyorfail)

### Deduplicate by two columns

Encode a tuple to avoid ambiguity when either component contains punctuation.

```php
$visits = collection([['user' => 2, 'day' => 1], ['user' => 2, 'day' => 1]]);
return $visits->uniqueStrict(fn ($v) => json_encode([$v['user'], $v['day']], JSON_THROW_ON_ERROR))
    ->values()->all();
// => [['user' => 2, 'day' => 1]]
```

[uniqueStrict()](reference/grouping.md#uniquestrict) · [values()](reference/reading.md#values)

### Normalize a field inside each row

Apply built-in functions from left to right. Preserve unrelated fields.

```php
$rows = collection([['email' => ' ADA@EXAMPLE.ORG ', 'id' => 7]]);
return $rows->cast(['email' => ['trim', 'strtolower']])->all();
// => [['email' => 'ada@example.org', 'id' => 7]]
```

[cast()](reference/reshaping.md#cast)

## Reporting and relationships

### Sum paid orders by currency

Group before adding amounts so unrelated currencies never share a total.

```php
$orders = collection([
    ['paid' => true, 'currency' => 'EUR', 'cents' => 150],
    ['paid' => false, 'currency' => 'EUR', 'cents' => 300],
    ['paid' => true, 'currency' => 'USD', 'cents' => 90],
]);
return $orders->where('paid')->groupBy('currency')
    ->map(fn ($group) => $group->sum('cents'))->all();
// => ['EUR' => 150, 'USD' => 90]
```

[where()](reference/filtering.md#where) · [groupBy()](reference/grouping.md#groupby) · [map()](reference/mapping.md#map) · [sum()](reference/aggregates.md#sum)

### Calculate a completion rate

The denominator is the full collection. Use a fallback when the dataset is empty.

```php
return collection([true, true, false])->percentage(fn ($done) => $done, precision: 1) ?? 0;
// => 66.7
```

[percentage()](reference/aggregates.md#percentage)

### Rank with a tie-breaker

Sort highest scores first. Equal scores use ascending names.

```php
$rows = collection([['name' => 'Zoe', 'score' => 4], ['name' => 'Ada', 'score' => 4]]);
return $rows->sortBy(['score' => 'desc', 'name'])->pluck('name')->all();
// => ['Ada', 'Zoe']
```

[sortBy()](reference/sorting.md#sortby) · [pluck()](reference/mapping.md#pluck)

### Join orders to customers

Use a left join so deleted customers still appear in the report.

```php
$orders = collection([['buyer' => 1], ['buyer' => 2]]);
return $orders->leftJoinBy([['id' => 1, 'name' => 'Ada']], 'buyer', 'id')
    ->map(fn ($pair) => $pair['right']['name'] ?? 'Unknown')->all();
// => ['Ada', 'Unknown']
```

[leftJoinBy()](reference/joins.md#leftjoinby) · [map()](reference/mapping.md#map)

### Find orphaned records

Select orders whose foreign key has no partner.

```php
$orders = collection([['buyer' => 1], ['buyer' => 2]]);
return $orders->antiJoinBy([['id' => 1]], 'buyer', 'id')->pluck('buyer')->all();
// => [2]
```

[antiJoinBy()](reference/joins.md#antijoinby) · [pluck()](reference/mapping.md#pluck)

### Build a category tree

Use integer IDs and a parent reference. Inspect the first root and its children.

```php
$categories = collection([['id' => 1], ['id' => 2, 'parent_id' => 1]]);
return $categories->toTree()->first();
// => ['id' => 1, 'children' => [['id' => 2, 'parent_id' => 1, 'children' => []]]]
```

[toTree()](reference/structure.md#totree) · [first()](reference/finding.md#first)

### Build a sales matrix

Repeated cells accumulate quantities. Missing combinations have no entry.

```php
$rows = collection([
    ['city' => 'Oslo', 'sku' => 'A', 'qty' => 2],
    ['city' => 'Oslo', 'sku' => 'A', 'qty' => 3],
]);
return $rows->pivot('city', 'sku', 'qty')->all();
// => ['Oslo' => ['A' => 5]]
```

[pivot()](reference/grouping.md#pivot)

### Compute a running balance

Keep intermediate totals to draw a balance history.

```php
return collection([10, -3, 5])->scan(fn ($balance, $delta) => $balance + $delta, 0)->all();
// => [10, 7, 12]
```

[scan()](reference/mapping.md#scan)

### Compare adjacent readings

Use overlapping pairs and subtract the first reading from the last.

```php
return collection([12, 16, 15])->sliding(2)
    ->map(fn ($pair) => $pair->last() - $pair->first())->all();
// => [4, -1]
```

[sliding()](reference/slicing.md#sliding) · [map()](reference/mapping.md#map)

## Files and streams

### Read a semicolon export

Normalize the file header once. Keep identifiers as strings to preserve leading zeroes.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "ID;NAME\n007;Ada\n");
rewind($file);
return LazyCollection::csv($file, header: fn ($h) => array_map('strtolower', $h), delimiter: ';')
    ->pluck('name', 'id')->all();
// => ['007' => 'Ada']
```

[LazyCollection.csv()](reference/streams.md#csv) · [LazyCollection.pluck()](reference/streams.md#pluck)

### Import headerless TSV

Explicit names apply to the first data row too.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "7\tAda\n8\tZoe");
rewind($file);
return LazyCollection::csv($file, delimiter: "\t", header: ['id', 'name'])->first();
// => ['id' => '7', 'name' => 'Ada']
```

[LazyCollection.csv()](reference/streams.md#csv)

### Accept a missing trailing column

Pad short records with null. Unexpected extra columns still fail.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "name,age\nAda\n");
rewind($file);
return LazyCollection::csv($file, onMismatch: 'pad')->first();
// => ['name' => 'Ada', 'age' => null]
```

[LazyCollection.csv()](reference/streams.md#csv)

### Locate a malformed CSV record

Catch errors at consumption time. Give the operator a physical line number.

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

[LazyCollection.csv()](reference/streams.md#csv) · [LazyCollection.count()](reference/streams.md#count)

### Read a quoted multiline field

Embedded newlines belong to the same record. Its key is the starting line.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "id,note\n1,\"a\nb\"\n2,c");
rewind($file);
return LazyCollection::csv($file, lineNumbers: true)->all();
// => [2 => ['id' => '1', 'note' => 'a\nb'], 4 => ['id' => '2', 'note' => 'c']]
```

[LazyCollection.csv()](reference/streams.md#csv)

### Stream NDJSON

Decode one non-blank line at a time. Stop at the first qualifying record.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "{\"id\":1}\n\n{\"id\":2}\n");
rewind($file);
return LazyCollection::lines($file, skipEmpty: true)
    ->map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR))
    ->firstWhere('id', 2);
// => ['id' => 2]
```

[LazyCollection.lines()](reference/streams.md#lines) · [LazyCollection.map()](reference/streams.md#map) · [LazyCollection.firstWhere()](reference/streams.md#firstwhere)

### Find errors in a log

Cap the size of each line and keep the original line numbers for diagnostics.

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "# start\nOK\nERROR timeout\nERROR busy\n");
rewind($file);
return LazyCollection::lines($file, comment: '#', lineNumbers: true, maxLineBytes: 4096)
    ->filter(fn ($line) => str_contains($line, 'ERROR'))->take(1)->all();
// => [3 => 'ERROR timeout']
```

[LazyCollection.lines()](reference/streams.md#lines) · [LazyCollection.filter()](reference/streams.md#filter) · [LazyCollection.take()](reference/streams.md#take)

### Process bounded batches

A database writer could save each batch in the callback. Here we record sizes including the partial batch.

```php
$sizes = new ArrayObject();
LazyCollection::range(1, 7)->chunk(3, preserveKeys: false)
    ->each(fn ($batch) => $sizes->append($batch->count()));
return $sizes->getArrayCopy();
// => [3, 3, 1]
```

[LazyCollection.chunk()](reference/streams.md#chunk) · [LazyCollection.each()](reference/streams.md#each)

### Preview an infinite sequence

Put the limit before a terminal operation. A factory can restart at one.

```php
$ids = LazyCollection::make(function () {
    for ($i = 1; ; $i++) {
        yield $i;
    }
});
return $ids->take(3)->all();
// => [1, 2, 3]
```

[LazyCollection.make()](reference/streams.md#make) · [LazyCollection.take()](reference/streams.md#take)

### Keep repeated page keys

Different pages can both start at zero. Assign new positions while streaming.

```php
$pages = LazyCollection::make(function () {
    yield from ['first'];
    yield from ['second'];
});
return $pages->values()->all();
// => ['first', 'second']
```

[LazyCollection.make()](reference/streams.md#make) · [LazyCollection.values()](reference/streams.md#values)

### Read a one-shot source twice

Replay a preview without losing the first row. Keep this cache bounded by limiting input.

```php
$source = (function () { yield 10; yield 20; })();
$rows = LazyCollection::make($source)->take(2)->remember();
return [$rows->first(), $rows->all()];
// => [10, [10, 20]]
```

[LazyCollection.remember()](reference/streams.md#remember) · [LazyCollection.first()](reference/streams.md#first)
