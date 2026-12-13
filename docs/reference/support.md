# Exceptions and higher-order messages

[Methods](../methods.md) · [Troubleshooting](../troubleshooting.md) · [Run examples](../getting-started.md#running-examples)

Import exception classes from `Collection\Exceptions`. The examples use fully qualified names so they work with the common bootstrap.

## ItemNotFoundException::__construct()

**ItemNotFoundException**

A required lookup found no match. Catch this subclass of UnderflowException to distinguish a missing row from a stored null.

```text
__construct(string $message = 'The collection contains no matching items.')
```

```php
try {
    return collection([])->firstOrFail();
} catch (\Collection\Exceptions\ItemNotFoundException $error) {
    return 'No rows';
}
// => 'No rows'
```

See [required fields](reading.md#getorfail) and [required rows](finding.md#firstorfail).

## MultipleItemsFoundException::__construct()

**MultipleItemsFoundException**

A uniqueness check found more than one result. This OverflowException carries the number of matches in its readonly count property.

```text
__construct(int $count)
```

```php
try {
    return collection([1, 1, 2])->sole(fn ($id) => $id === 1);
} catch (\Collection\Exceptions\MultipleItemsFoundException $error) {
    return $error->count;
}
// => 2
```

## getCount()

**MultipleItemsFoundException**

Read the number of matches without parsing an error message. Use [hasSole](finding.md#hassole) if a boolean is enough.

```text
getCount(): int
```

```php
$error = new \Collection\Exceptions\MultipleItemsFoundException(3);
return $error->getCount();
// => 3
```

### Count only rows matching the requested field

```php
try {
    return collection([['id' => 1], ['id' => 2], ['id' => 1]])->sole('id', 1);
} catch (\Collection\Exceptions\MultipleItemsFoundException $error) {
    return $error->getCount();
}
// => 2
```

## CsvException::__construct()

**CsvException** · Since 2.1.0

A malformed record raises this UnexpectedValueException during iteration. The starting physical line is always available. Expected and actual widths are optional because a quoting error can prevent counting columns.

```text
__construct(int $startLine, string $reason, ?int $expectedColumns = NULL, ?int $actualColumns = NULL)
```

```php
$error = new \Collection\Exceptions\CsvException(8, 'Uneven record', 3, 2);
return [$error->startLine, $error->expectedColumns, $error->actualColumns];
// => [8, 3, 2]
```

See [a real CSV failure](../cookbook.md#locate-a-malformed-csv-record).

## HigherOrderCollectionProxy::__construct()

**HigherOrderCollectionProxy**

Reading a registered method as a property constructs this helper. The collection supplies the receiver, operation and field resolver. Prefer the property syntax below so the resolver uses the collection's path settings.

```text
__construct(Collection $collection, string $method, Closure $resolver)
```

```php
$proxy = collection([['qty' => 3]])->sum;
return $proxy instanceof \Collection\HigherOrderCollectionProxy;
// => true
```

## __get()

**HigherOrderCollectionProxy**

Resolve a property or path on each item and supply it to the operation. The following is equivalent to passing a field selector to sum.

```text
__get(string $key): mixed
```

```php
$rows = collection([['stats' => ['qty' => 3]], ['stats' => ['qty' => 5]]]);
return $rows->sum->{'stats.qty'};
// => 8
```

## __call()

**HigherOrderCollectionProxy**

Invoke an instance method with the same arguments on every object. Use [map](mapping.md#map) to collect the return values or [each](mapping.md#each) for side effects.

```text
__call(string $method, array $parameters): mixed
```

```php
$dates = collection([new DateTimeImmutable('2026-03-01')]);
return $dates->map->format('Y-m')->all();
// => ['2026-03']
```
