# Finding reference

[All methods](../methods.md) · [Guide](../filtering.md) · [Running examples](../getting-started.md#running-examples)

## first()

**Collection**

First item, or the first passing `$callback`. `$default` may be a Closure.

Prefer `firstOrFail()` when an empty result should interrupt the pipeline.

```text
first(?callable $callback = NULL, mixed $default = NULL): mixed
```

```php
return collection([1, 2, 3, 4])->first(fn ($n) => $n > 2);
// => 3
```

### Supply a fallback for an empty collection

```php
return collection()->first(default: fn () => 'none');
// => 'none'
```

See also · [LazyCollection.first()](streams.md#first) · [Collection.firstOrFail()](finding.md#firstorfail) · [Collection.firstWhere()](filtering.md#firstwhere) · [Collection.sole()](finding.md#sole)

## last()

**Collection**

Last item, or the last passing `$callback`. `$default` may be a Closure.

```text
last(?callable $callback = NULL, mixed $default = NULL): mixed
```

```php
return collection([1, 2, 3, 4])->last(fn ($n) => $n > 2);
// => 4
```

### Supply a fallback for an empty collection

```php
return collection()->last(default: fn () => 'none');
// => 'none'
```

See also · [LazyCollection.last()](streams.md#last) · [Collection.first()](finding.md#first)

## firstOrFail()

**Collection**

Return the first matching item. Throw `ItemNotFoundException` if none match.

```text
firstOrFail(mixed $key = NULL, mixed $operator = NULL, mixed $value = NULL): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->firstOrFail('id', 2);
// => ['id' => 2, 'name' => 'Ada']
```

### Use a custom predicate

```php
return collection([1, 2, 3])->firstOrFail(fn ($n) => $n % 2 === 0);
// => 2
```

See also · [LazyCollection.firstOrFail()](streams.md#firstorfail) · [Collection.first()](finding.md#first) · [Collection.firstWhere()](filtering.md#firstwhere) · [Collection.sole()](finding.md#sole)

## firstKey()

**Collection**

Key of the first item, or of the first item passing `$callback`.

```text
firstKey(?callable $callback = NULL): string|int|null
```

```php
return collection([1, 2, 3, 4])->firstKey(fn ($n) => $n > 2);
// => 2
```

### Get a key without a predicate

```php
return collection(['a' => 1, 'b' => 2])->firstKey();
// => 'a'
```

See also · [Collection.lastKey()](finding.md#lastkey) · [Collection.search()](finding.md#search)

## lastKey()

**Collection**

Key of the last item, or of the last item passing `$callback`.

```text
lastKey(?callable $callback = NULL): string|int|null
```

```php
return collection([1, 2, 3, 4])->lastKey(fn ($n) => $n > 2);
// => 3
```

### Get a key without a predicate

```php
return collection(['a' => 1, 'b' => 2])->lastKey();
// => 'b'
```

See also · [Collection.firstKey()](finding.md#firstkey) · [Collection.search()](finding.md#search)

## value()

**Collection**

Value at `$path` from the first item where that path exists.

```text
value(Path|array|string|int $path, mixed $default = NULL): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->value('name');
// => 'Zoe'
```

### Skip missing fields but accept nulls

```php
return collection([[], ['id' => null], ['id' => 2]])->value('id', 'unknown');
// => null
```

See also · [Collection.find()](finding.md#find) · [Collection.pluck()](mapping.md#pluck)

## find()

**Collection**

First item whose value at `$path` is strictly equal to `$value`.

```text
find(Path|array|string|int $path, mixed $value, mixed $default = NULL): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->find('id', 1);
// => ['id' => 1, 'name' => 'Zoe']
```

### Provide a default for a missing match

```php
return collection([['id' => 1]])->find('id', 3, 'anonymous');
// => 'anonymous'
```

See also · [Collection.value()](finding.md#value) · [Collection.pluck()](mapping.md#pluck)

## sole()

**Collection**

Require exactly one match. Zero matches throw `ItemNotFoundException`. Several throw `MultipleItemsFoundException`.

```text
sole(mixed $key = NULL, mixed $operator = NULL, mixed $value = NULL): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->sole('id', 2);
// => ['id' => 2, 'name' => 'Ada']
```

### Use a custom predicate

```php
return collection([1, 2, 3])->sole(fn ($n) => $n % 2 === 0);
// => 2
```

See also · [Collection.first()](finding.md#first) · [Collection.firstOrFail()](finding.md#firstorfail) · [Collection.firstWhere()](filtering.md#firstwhere)

## hasSole()

**Collection**

Whether exactly one item matches the criteria.

```text
hasSole(mixed $key = NULL, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->hasSole('id', 2);
// => true
```

### Use a custom predicate

```php
return collection([1, 2, 3])->hasSole(fn ($n) => $n % 2 === 0);
// => true
```

See also · [Collection.hasMany()](finding.md#hasmany) · [Collection.sole()](finding.md#sole)

## hasMany()

**Collection**

Whether more than one item matches the criteria.

```text
hasMany(mixed $key = NULL, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->hasMany('id', 2);
// => false
```

### Use a custom predicate

```php
return collection([1, 2, 3])->hasMany(fn ($n) => $n % 2 === 0);
// => false
```

See also · [Collection.hasSole()](finding.md#hassole) · [Collection.sole()](finding.md#sole)

## containsOneItem()

**Collection**

Whether exactly one item exists (or matches `$callback`).

```text
containsOneItem(?callable $callback = NULL): bool
```

```php
return collection([1, 2])->containsOneItem(fn ($n) => $n > 1);
// => true
```

### Check the whole collection

```php
return collection([2, 3])->containsOneItem();
// => false
```

See also · [Collection.containsManyItems()](finding.md#containsmanyitems)

## containsManyItems()

**Collection**

Whether more than one item exists (or matches `$callback`).

```text
containsManyItems(?callable $callback = NULL): bool
```

```php
return collection([1, 2])->containsManyItems(fn ($n) => $n > 1);
// => false
```

### Check the whole collection

```php
return collection([2, 3])->containsManyItems();
// => true
```

See also · [Collection.containsOneItem()](finding.md#containsoneitem)

## contains()

**Collection**

Whether the collection contains a value, a passing item, or a matching path. One argument: callable -> any item passes. Otherwise loose in_array(). Two or three arguments: where()-style condition.

```text
contains(mixed $key, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->contains('id', '1');
// => true
```

### Use a custom predicate

```php
return collection([1, 2, 3])->contains(fn ($n) => $n % 2 === 0);
// => true
```

### Compare a scalar against numeric strings

```php
return collection(['1'])->contains(1);
// => true
```

See also · [LazyCollection.contains()](streams.md#contains) · [Collection.containsStrict()](filtering.md#containsstrict) · [Collection.some()](finding.md#some) · [Collection.doesntContain()](finding.md#doesntcontain)

## doesntContain()

**Collection**

Whether the collection does not contain the value. The opposite of contains().

```text
doesntContain(mixed $key, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->doesntContain('id', '1');
// => false
```

### Use a custom predicate

```php
return collection([1, 2, 3])->doesntContain(fn ($n) => $n % 2 === 0);
// => false
```

### Compare a scalar against numeric strings

```php
return collection(['1'])->doesntContain(1);
// => false
```

See also · [Collection.contains()](finding.md#contains) · [Collection.containsStrict()](filtering.md#containsstrict) · [Collection.some()](finding.md#some) · [Collection.doesntContainStrict()](filtering.md#doesntcontainstrict)

## some()

**Collection**

Alias for contains().

```text
some(mixed $key, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->some('id', '1');
// => true
```

### Use a custom predicate

```php
return collection([1, 2, 3])->some(fn ($n) => $n % 2 === 0);
// => true
```

### Compare a scalar against numeric strings

```php
return collection(['1'])->some(1);
// => true
```

See also · [Collection.contains()](finding.md#contains) · [Collection.containsStrict()](filtering.md#containsstrict) · [Collection.doesntContain()](finding.md#doesntcontain) · [Collection.doesntContainStrict()](filtering.md#doesntcontainstrict)

## every()

**Collection**

Whether every item passes the test. True for an empty collection.

```text
every(mixed $key, mixed $operator = NULL, mixed $value = NULL): bool
```

```php
return collection([1, 2])->every(fn ($n) => $n > 0);
// => true
```

### Use a custom predicate

```php
return collection([1, 2, 3])->every(fn ($n) => $n % 2 === 0);
// => false
```

See also · [LazyCollection.every()](streams.md#every) · [Collection.contains()](finding.md#contains)

## search()

**Collection**

Key of the first item equal to `$value` (loose by default) or passing a callable. False if none.

Check the result with `!== false` because zero is a valid key.

```text
search(mixed $value, bool $strict = false): string|int|false
```

```php
return collection(['a', 'b', 'c'])->search('b');
// => 1
```

### Find a boundary by callback

```php
return collection([1, 4, 7])->search(fn ($n) => $n > 2);
// => 1
```

See also · [Collection.firstKey()](finding.md#firstkey) · [Collection.lastKey()](finding.md#lastkey)

## after()

**Collection**

Item right after the first item equal to `$value` (or passing a callable).

```text
after(mixed $value, bool $strict = false): mixed
```

```php
return collection(['a', 'b', 'c'])->after('b');
// => 'c'
```

### Find a boundary by callback

```php
return collection([1, 4, 7])->after(fn ($n) => $n > 2);
// => 7
```

See also · [Collection.before()](finding.md#before) · [Collection.search()](finding.md#search)

## before()

**Collection**

Item right before the first item equal to `$value` (or passing a callable).

```text
before(mixed $value, bool $strict = false): mixed
```

```php
return collection(['a', 'b', 'c'])->before('b');
// => 'a'
```

### Find a boundary by callback

```php
return collection([1, 4, 7])->before(fn ($n) => $n > 2);
// => 1
```

See also · [Collection.after()](finding.md#after) · [Collection.search()](finding.md#search)
