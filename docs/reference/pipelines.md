# Pipelines reference

[All methods](../methods.md) · [Guide](../pipelines.md) · [Running examples](../getting-started.md#running-examples)

## pipe()

**Collection**

Pass the collection to `$callback` and return its result.

```text
pipe(callable $callback): mixed
```

```php
return collection([1, 2])->pipe(fn ($c) => $c->sum());
// => 3
```

### Return a different data shape

```php
return collection(['a', 'b'])->pipe(fn ($c) => ['count' => $c->count()]);
// => ['count' => 2]
```

See also · [Collection.pipeInto()](pipelines.md#pipeinto) · [Collection.pipeThrough()](pipelines.md#pipethrough) · [Collection.tap()](pipelines.md#tap)

## pipeInto()

**Collection**

Return new `$class`(`$this`).

```text
pipeInto(string $class): mixed
```

```php
class Report { public function __construct(public Collection $rows) {} }
return collection([1, 2])->pipeInto(Report::class)->rows->count();
// => 2
```

### Construct an object that holds the collection

```php
class Batch { public function __construct(public Collection $items) {} }
return collection(['x'])->pipeInto(Batch::class)->items->first();
// => 'x'
```

See also · [Collection.pipe()](pipelines.md#pipe) · [Collection.pipeThrough()](pipelines.md#pipethrough) · [Collection.tap()](pipelines.md#tap)

## pipeThrough()

**Collection**

Pass the collection through callables in order. Each gets the previous result.

```text
pipeThrough(array $callbacks): mixed
```

```php
return collection([1, 2])->pipeThrough([fn ($c) => $c->take(1), fn ($c) => $c->sum()]);
// => 1
```

### Pass a scalar between stages

```php
return collection([1, 2])->pipeThrough([fn ($c) => $c->sum(), fn ($sum) => $sum * 10]);
// => 30
```

See also · [Collection.pipe()](pipelines.md#pipe) · [Collection.pipeInto()](pipelines.md#pipeinto) · [Collection.tap()](pipelines.md#tap)

## tap()

**Collection**

Call `$callback`(`$this`) for side effects and return `$this`.

```text
tap(callable $callback): static
```

```php
$log = new ArrayObject();
$total = collection([1, 2])->tap(fn ($c) => $log->append($c->count()))->sum();
return [$log[0], $total];
// => [2, 3]
```

### Inspect without changing the return type

```php
return collection([1, 2])->tap(fn ($rows) => $rows->count())->all();
// => [1, 2]
```

See also · [Collection.pipe()](pipelines.md#pipe) · [Collection.pipeInto()](pipelines.md#pipeinto) · [Collection.pipeThrough()](pipelines.md#pipethrough)

## dump()

**Collection**

Dump the items (and any extra values) and keep chaining.

```text
dump(mixed ...$args): static
```

```php ignore
collection(['id' => 7])->dump()->all();
```

### Include a label and keep the result

```php ignore
$total = collection([1, 2])->dump('Before summing')->sum();
```

Output formatting depends on the installed dumper. Continue chaining after inspection.

See also · [Collection.dd()](pipelines.md#dd)

## dd()

**Collection**

Dump the items (and any extra values) and end the script.

```text
dd(mixed ...$args): never
```

```php ignore
collection(['id' => 7])->dd();
```

Output formatting depends on the installed dumper. This stops the process.

### Include context when stopping a pipeline

```php ignore
$rows = collection([['id' => 1], ['id' => 1]]);
$rows->duplicates('id')->dd('Duplicate IDs', $rows->count());
```

See also · [Collection.dump()](pipelines.md#dump)

## ensure()

**Collection**

Assert that every item is of one of the given types. Types: int, float, string, bool, array, null, numeric, scalar, object, callable, iterable, countable, mixed, or a class/interface name.

```text
ensure(array|string $types): static
```

```php
return collection([1, 2])->ensure('int')->all();
// => [1, 2]
```

### Allow several input types

```php
return collection([1, 'x'])->ensure(['int', 'string'])->all();
// => [1, 'x']
```

See also · [Collection.cast()](reshaping.md#cast)
