# Writing reference

[All methods](../methods.md) · [Guide](../reading-writing.md) · [Running examples](../getting-started.md#running-examples)

## getOrPut()

**Collection** · Mutates

Value at `$path`. When missing, store `$value` (a Closure is called) and return it.

```text
getOrPut(Path|string|int $path, mixed $value): mixed
```

```php
$c = collection([]);
$c->getOrPut('key', fn () => 9);
return $c->all();
// => ['key' => 9]
```

### Retain a stored null

```php
return collection(['token' => null])->getOrPut('token', 'default');
// => null
```

See also · [Collection.get()](reading.md#get) · [Collection.pull()](writing.md#pull)

## set()

**Collection** · Mutates

Set a value at a path (mutates). Wildcards set every match. `$overwrite` = false only fills paths that do not exist yet.

```text
set(Path|string|int $path, mixed $value = NULL, bool $overwrite = true): static
```

```php
return collection(['a' => 1])->set('user.name', 'Ada')->all();
// => ['a' => 1, 'user' => ['name' => 'Ada']]
```

### Only fill missing fields on every child

```php
return collection(['rows' => [['id' => null], []]])
    ->set('rows.*.id', 9, overwrite: false)->all();
// => ['rows' => [['id' => null], ['id' => 9]]]
```

### Write a literal key containing dots

```php
return collection()->set(Path::of('user.id'), 3)->all();
// => ['user.id' => 3]
```

See also · [Collection.put()](writing.md#put) · [Collection.forget()](writing.md#forget)

## put()

**Collection** · Mutates

Alias for set().

```text
put(Path|string|int $key, mixed $value): static
```

```php
return collection(['a' => 1])->put('user.name', 'Ada')->all();
// => ['a' => 1, 'user' => ['name' => 'Ada']]
```

### Overwrite an existing value

```php
return collection(['qty' => 1])->put('qty', 0)->all();
// => ['qty' => 0]
```

See also · [Collection.set()](writing.md#set) · [Collection.forget()](writing.md#forget)

## forget()

**Collection** · Mutates

Remove one or more paths (mutates). Wildcards remove every match.

```text
forget(mixed $keys, Path|string|int ...$more): static
```

```php
return collection(['a' => 1, 'b' => 2])->forget('a')->all();
// => ['b' => 2]
```

### Remove several paths at once

```php
return collection(['id' => 1, 'a' => 2, 'b' => 3])->forget(['a', 'b'])->all();
// => ['id' => 1]
```

See also · [Collection.set()](writing.md#set) · [Collection.put()](writing.md#put)

## remove()

**Collection** · Mutates

Alias for forget().

```text
remove(mixed $keys, Path|string|int ...$more): static
```

```php
return collection(['a' => 1, 'b' => 2])->remove('a')->all();
// => ['b' => 2]
```

### Remove several paths at once

```php
return collection(['id' => 1, 'a' => 2, 'b' => 3])->remove(['a', 'b'])->all();
// => ['id' => 1]
```

See also · [Collection.forget()](writing.md#forget) · [Collection.pull()](writing.md#pull)

## pull()

**Collection** · Mutates

Get the value at `$path` and remove it (mutates).

```text
pull(Path|string|int $path, mixed $default = NULL): mixed
```

```php
$c = collection(['token' => 1]);
$token = $c->pull('token');
return [$token, $c->all()];
// => [1, []]
```

### Use a fallback without creating a key

```php
return collection()->pull('optional', 'unknown');
// => 'unknown'
```

See also · [Collection.getOrPut()](writing.md#getorput) · [Collection.get()](reading.md#get)

## clear()

**Collection** · Mutates

Remove all items.

```text
clear(): static
```

```php
return collection([1, 2])->clear()->all();
// => []
```

### Observe the change through another reference

```php
$rows = collection([1]);
$alias = $rows;
$rows->clear();
return $alias->isEmpty();
// => true
```

See also · [Collection.pop()](writing.md#pop) · [Collection.shift()](writing.md#shift) · [Collection.splice()](writing.md#splice)

## push()

**Collection** · Mutates

Append one or more values.

```text
push(mixed ...$values): static
```

```php
return collection([1])->push(2, 3)->all();
// => [1, 2, 3]
```

### Pass a nested array as one item

```php
return collection()->push(['id' => 1])->all();
// => [['id' => 1]]
```

See also · [Collection.add()](writing.md#add) · [Collection.prepend()](writing.md#prepend) · [Collection.unshift()](writing.md#unshift)

## add()

**Collection** · Mutates

Append a single value.

```text
add(mixed $item): static
```

```php
return collection([1])->add(2)->all();
// => [1, 2]
```

### Pass a nested array as one item

```php
return collection()->add(['id' => 1])->all();
// => [['id' => 1]]
```

See also · [Collection.push()](writing.md#push) · [Collection.prepend()](writing.md#prepend) · [Collection.unshift()](writing.md#unshift)

## prepend()

**Collection** · Mutates

Put a value at the beginning, optionally under `$key`.

```text
prepend(mixed $value, mixed $key = NULL): static
```

```php
return collection(['b' => 2])->prepend(1, 'a')->all();
// => ['a' => 1, 'b' => 2]
```

### Prepend without providing a key

```php
return collection(['b'])->prepend('a')->all();
// => ['a', 'b']
```

See also · [Collection.push()](writing.md#push) · [Collection.add()](writing.md#add) · [Collection.unshift()](writing.md#unshift)

## unshift()

**Collection** · Mutates

Put one or more values at the beginning.

```text
unshift(mixed ...$values): static
```

```php
return collection([3])->unshift(1, 2)->all();
// => [1, 2, 3]
```

### Pass a nested array as one item

```php
return collection()->unshift(['id' => 1])->all();
// => [['id' => 1]]
```

See also · [Collection.push()](writing.md#push) · [Collection.add()](writing.md#add) · [Collection.prepend()](writing.md#prepend)

## pop()

**Collection** · Mutates

Remove and return the last item. With `$count` > 1 a collection of removed items.

```text
pop(int $count = 1): mixed
```

```php
$c = collection([1, 2, 3]);
$removed = $c->pop();
return [$removed, $c->all()];
// => [3, [1, 2]]
```

### Remove several items in one call

```php
return collection([1, 2, 3])->pop(2)->all();
// => [3, 2]
```

See also · [Collection.shift()](writing.md#shift) · [Collection.splice()](writing.md#splice) · [Collection.clear()](writing.md#clear)

## shift()

**Collection** · Mutates

Remove and return the first item. With `$count` > 1 a collection of removed items.

```text
shift(int $count = 1): mixed
```

```php
$c = collection([1, 2, 3]);
$removed = $c->shift();
return [$removed, $c->all()];
// => [1, [2, 3]]
```

### Remove several items in one call

```php
return collection([1, 2, 3])->shift(2)->all();
// => [1, 2]
```

See also · [Collection.pop()](writing.md#pop) · [Collection.splice()](writing.md#splice) · [Collection.clear()](writing.md#clear)

## splice()

**Collection** · Mutates

Remove a portion of the items and return it. `$replacement` is inserted instead.

```text
splice(int $offset, ?int $length = NULL, mixed $replacement = []): static
```

```php
$c = collection([1, 2, 3]);
$old = $c->splice(1, 1, [9]);
return [$old->all(), $c->all()];
// => [[2], [1, 9, 3]]
```

### Remove through the end

```php
return collection([1, 2, 3])->splice(1)->all();
// => [2, 3]
```

See also · [Collection.pop()](writing.md#pop) · [Collection.shift()](writing.md#shift) · [Collection.clear()](writing.md#clear)

## transform()

**Collection** · Mutates

Replace every item with `$callback`(`$item`, `$key`) in place.

```text
transform(callable $callback): static
```

```php
return collection([1, 2])->transform(fn ($n) => $n * 2)->all();
// => [2, 4]
```

### Pass a built-in function

```php
return collection(['a' => ' Ada '])->transform(trim(...))->all();
// => ['a' => 'Ada']
```

See also · [Collection.map()](mapping.md#map) · [Collection.each()](mapping.md#each)

## insert()

**Collection** · Returns new collection

Insert `$value` at position `$index` and re-index (negative counts from the end).

```text
insert(int $index, mixed $value): static
```

```php
return collection([1, 3])->insert(1, 2)->all();
// => [1, 2, 3]
```

### Insert relative to the end

```php
return collection(['a', 'c'])->insert(-1, 'b')->all();
// => ['a', 'b', 'c']
```

See also · [Collection.splice()](writing.md#splice)

## copy()

**Collection** · Returns new collection

A copy whose nested collections are copied too (other objects are shared).

```text
copy(): static
```

```php
$c = collection([1]);
$copy = $c->copy()->push(2);
return [$c->all(), $copy->all()];
// => [[1], [1, 2]]
```

### Copy nested collections independently

```php
$original = collection(['items' => collection([1])]);
$original->copy()->get('items')->push(2);
return $original->toArray();
// => ['items' => [1]]
```

See also · [Collection.toBase()](creation.md#tobase)
