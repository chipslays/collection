# Iteration reference

[All methods](../methods.md) · [Guide](../reading-writing.md) · [Running examples](../getting-started.md#running-examples)

## getIterator()

**Collection**

Iterate over the items, so a collection can be used in foreach.

```text
getIterator(): Traversable
```

```php
return iterator_to_array(collection(['a' => 2])->getIterator());
// => ['a' => 2]
```

See also · [LazyCollection.getIterator()](streams.md#getiterator) · [Collection.getCachingIterator()](iteration.md#getcachingiterator)

## getCachingIterator()

**Collection**

Wrap the collection iterator in PHP's CachingIterator.

```text
getCachingIterator(int $flags = 1): CachingIterator
```

```php
return iterator_to_array(collection(['a' => 2])->getCachingIterator());
// => ['a' => 2]
```

### Keep a full cache after iteration

```php
$items = collection(['x'])->getCachingIterator(CachingIterator::FULL_CACHE);
iterator_to_array($items);
return $items->getCache();
// => ['x']
```

See also · [Collection.getIterator()](iteration.md#getiterator)

## offsetExists()

**Collection**

isset(`$c`['a.b']) - the path exists and its value is not null.

```text
offsetExists(mixed $offset): bool
```

```php
$c = collection(['id' => 7]);
return isset($c['id']);
// => true
```

### Distinguish null from absence

```php
$row = collection(['x' => null]);
return [isset($row['x']), $row->has('x')];
// => [false, true]
```

See also · [Collection.offsetGet()](iteration.md#offsetget) · [Collection.offsetSet()](iteration.md#offsetset) · [Collection.offsetUnset()](iteration.md#offsetunset)

## offsetGet()

**Collection**

Get the value at a dot-notation path with array syntax.

```text
offsetGet(mixed $offset): mixed
```

```php
$c = collection(['user' => ['id' => 7]]);
return $c['user.id'];
// => 7
```

### Read a literal dotted key

```php
$row = collection(['user.id' => 5]);
return $row['user.id'];
// => 5
```

See also · [Collection.offsetExists()](iteration.md#offsetexists) · [Collection.offsetSet()](iteration.md#offsetset) · [Collection.offsetUnset()](iteration.md#offsetunset)

## offsetSet()

**Collection** · Mutates

Set the value at a dot-notation path with array syntax. `$c`[] = `$value` appends.

```text
offsetSet(mixed $offset, mixed $value): void
```

```php
$c = collection();
$c['id'] = 7;
return $c->all();
// => ['id' => 7]
```

### Write through a nested path

```php
$row = collection();
$row['user.id'] = 1;
return $row->all();
// => ['user' => ['id' => 1]]
```

See also · [Collection.offsetExists()](iteration.md#offsetexists) · [Collection.offsetGet()](iteration.md#offsetget) · [Collection.offsetUnset()](iteration.md#offsetunset)

## offsetUnset()

**Collection** · Mutates

Remove the value at a dot-notation path with array syntax.

```text
offsetUnset(mixed $offset): void
```

```php
$c = collection(['id' => 7]);
unset($c['id']);
return $c->all();
// => []
```

### Remove a nested field

```php
$row = collection(['user' => ['id' => 2, 'name' => 'Zoe']]);
unset($row['user.id']);
return $row->all();
// => ['user' => ['name' => 'Zoe']]
```

See also · [Collection.offsetExists()](iteration.md#offsetexists) · [Collection.offsetGet()](iteration.md#offsetget) · [Collection.offsetSet()](iteration.md#offsetset)
