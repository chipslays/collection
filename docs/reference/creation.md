# Creation reference

[All methods](../methods.md) · [Guide](../getting-started.md) · [Running examples](../getting-started.md#running-examples)

## __construct()

**Collection**

Create a collection from any arrayable value, optionally with a custom wildcard and path delimiter.

```text
__construct(mixed $items = [], string $wildcard = '*', string $delimiter = '.')
```

```php
return (new Collection(['a' => ['b' => 1]], delimiter: '/'))->get('a/b');
// => 1
```

See also · [LazyCollection.__construct()](streams.md#__construct) · [Collection.make()](creation.md#make) · [Collection.fromJson()](creation.md#fromjson) · [Collection.wrap()](creation.md#wrap)

## lazy()

**Collection** · Since 2.1.0

Defer subsequent operations over a snapshot of the current items.

```text
lazy(): LazyCollection
```

```php
return collection([1, 2, 3])->lazy()->take(2)->all();
// => [1, 2]
```

### Take a snapshot before changing the source

```php
$rows = collection([1]);
$stream = $rows->lazy();
$rows->push(2);
return $stream->all();
// => [1]
```

See also · [Collection.collect()](creation.md#collect) · [Collection.make()](creation.md#make)

## make()

**Collection** · Returns new collection

Create a collection from any arrayable value. A string holding a JSON array or object is decoded. Any other string is wrapped as a single item.

```text
static make(mixed $items = [], string $wildcard = '*', string $delimiter = '.'): static
```

```php
return Collection::make((object) ['id' => 7])->all();
// => ['id' => 7]
```

### Decode a JSON object automatically

```php
return Collection::make('{"id":7}')->all();
// => ['id' => 7]
```

### Use a custom separator

```php
return Collection::make(['user' => ['id' => 3]], delimiter: '/')->get('user/id');
// => 3
```

See also · [LazyCollection.make()](streams.md#make) · [Collection.__construct()](creation.md#__construct) · [Collection.fromJson()](creation.md#fromjson) · [Collection.wrap()](creation.md#wrap)

## fromJson()

**Collection** · Returns new collection

Create a collection from a JSON array or object. `$depth` and `$flags` are passed to json_decode(). JSON_THROW_ON_ERROR is always on.

```text
static fromJson(string $json, int $depth = 512, int $flags = 0, string $wildcard = '*', string $delimiter = '.'): static
```

```php
return Collection::fromJson('{"tags":["php"]}')->all();
// => ['tags' => ['php']]
```

### Keep integers larger than PHP supports as strings

```php
return Collection::fromJson('[123456789012345678901234]', flags: JSON_BIGINT_AS_STRING)->all();
// => ['123456789012345678901234']
```

See also · [Collection.make()](creation.md#make) · [Collection.__construct()](creation.md#__construct) · [Collection.wrap()](creation.md#wrap) · [Collection.unwrap()](creation.md#unwrap)

## wrap()

**Collection** · Returns new collection

Wrap a value into a collection: a collection is copied, an array is used as-is, null becomes empty, anything else becomes a single item.

```text
static wrap(mixed $value): static
```

```php
return Collection::wrap('php')->all();
// => ['php']
```

### Handle absent input

```php
return Collection::wrap(null)->all();
// => []
```

See also · [Collection.make()](creation.md#make) · [Collection.__construct()](creation.md#__construct) · [Collection.fromJson()](creation.md#fromjson) · [Collection.unwrap()](creation.md#unwrap)

## unwrap()

**Collection**

Get the underlying array from a collection. Any other value is returned unchanged.

```text
static unwrap(mixed $value): mixed
```

```php
return Collection::unwrap(collection([2, 3]));
// => [2, 3]
```

### Leave a scalar untouched

```php
return Collection::unwrap(7);
// => 7
```

See also · [Collection.make()](creation.md#make) · [Collection.__construct()](creation.md#__construct) · [Collection.fromJson()](creation.md#fromjson) · [Collection.wrap()](creation.md#wrap)

## empty()

**Collection** · Returns new collection

Create an empty collection.

```text
static empty(): static
```

```php
return Collection::empty()->all();
// => []
```

### Start an accumulator

```php
return Collection::empty()->push('first')->all();
// => ['first']
```

See also · [Collection.range()](creation.md#range) · [Collection.times()](creation.md#times)

## times()

**Collection** · Returns new collection

Create a collection by invoking `$callback` `$number` times (with 1..`$number`). Without a callback the numbers themselves are the items.

```text
static times(int $number, ?callable $callback = NULL): static
```

```php
return Collection::times(3, fn ($i) => $i * 10)->all();
// => [10, 20, 30]
```

### Generate positions without a callback

```php
return Collection::times(3)->all();
// => [1, 2, 3]
```

See also · [Collection.range()](creation.md#range) · [Collection.empty()](creation.md#empty)

## range()

**Collection** · Returns new collection

Create a collection of numbers (or letters) like range().

```text
static range(string|int|float $from, string|int|float $to, int|float $step = 1): static
```

```php
return Collection::range(2, 8, 2)->all();
// => [2, 4, 6, 8]
```

### Count down with a positive step

```php
return Collection::range(8, 2, 2)->all();
// => [8, 6, 4, 2]
```

See also · [LazyCollection.range()](streams.md#range) · [Collection.times()](creation.md#times) · [Collection.empty()](creation.md#empty)

## collect()

**Collection** · Returns new collection

Wrap the value at `$path` (or all items) into a new collection.

```text
collect(Path|string|int|null $path = NULL, mixed $default = NULL): static
```

```php
return collection(['tags' => ['a', 'b']])->collect('tags')->all();
// => ['a', 'b']
```

### Supply a fallback collection for a missing branch

```php
return collection([])->collect('tags', ['general'])->all();
// => ['general']
```

See also · [LazyCollection.collect()](streams.md#collect) · [Collection.lazy()](creation.md#lazy) · [Collection.make()](creation.md#make)

## toBase()

**Collection**

A plain Collection instance (useful from subclasses).

```text
toBase(): self
```

```php
return collection([1, 2])->toBase()->count();
// => 2
```

### Convert a subclass to the base class

```php
$rows = new class([2]) extends Collection {};
return get_class($rows->toBase());
// => 'Collection\\Collection'
```

See also · [Collection.copy()](writing.md#copy)
