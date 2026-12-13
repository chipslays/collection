# Reading reference

[All methods](../methods.md) · [Guide](../reading-writing.md) · [Running examples](../getting-started.md#running-examples)

## get()

**Collection**

Value at a dot-notation path, or `$default` (a Closure default is called). An exact top-level key wins over path parsing, so get('a.b') returns the item stored under the literal key 'a.b' when it exists.

An explicit null suppresses the fallback. Use `has()` to separate a missing path from a stored null.

```text
get(Path|string|int|null $path = NULL, mixed $default = NULL): mixed
```

```php
return collection(['user' => ['id' => 7]])->get('user.id', 0);
// => 7
```

### Evaluate a fallback only for missing keys

```php
$row = collection(['name' => null]);
return [$row->get('name', fn () => 'Guest'), $row->get('nickname', fn () => 'Guest')];
// => [null, 'Guest']
```

### Select matching children and keep their IDs

```php
return collection(['users' => [['id' => 5, 'name' => 'Ada']]])->get('users.*[id].name');
// => [5 => 'Ada']
```

### Bypass a literal key that shadows a nested path

```php
$row = collection(['a.b' => 1, 'a' => ['b' => 2]]);
return [$row->get('a.b'), $row->get(Path::of('a', 'b'))];
// => [1, 2]
```

### Search every depth

```php
return collection(['id' => 1, 'child' => ['id' => 2]])->get('**.id');
// => ['id' => 1, 'child.id' => 2]
```

See also · [Collection.getOrFail()](reading.md#getorfail) · [Collection.has()](reading.md#has) · [Collection.getMany()](reading.md#getmany)

## getOrFail()

**Collection** · Since 2.1.0

Require an existing path. Stored nulls count. A missing path or empty wildcard raises `ItemNotFoundException`.

Use `get()` when a fallback is appropriate.

```text
getOrFail(Path|string|int $path): mixed
```

```php
return collection(['id' => 7])->getOrFail('id');
// => 7
```

### Require a wildcard with actual matches

```php
return collection(['rows' => [['x' => null]]])->getOrFail('rows.*.x');
// => [null]
```

See also · [Collection.get()](reading.md#get) · [Collection.has()](reading.md#has) · [Collection.getMany()](reading.md#getmany)

## matchPaths()

**Collection** · Returns new collection · Since 2.1.0

List concrete paths and their values in traversal order.

```text
matchPaths(Path|array|string|int $path): static
```

```php
$hit = collection(['x' => ['id' => 2]])->matchPaths('**.id')[0];
return [$hit['path']->segments(), $hit['value']];
// => [['x', 'id'], 2]
```

### Return only matching values

```php
return collection(['a' => ['id' => 1], 'b' => ['id' => 2]])->matchPaths('*.id')->pluck('value')->all();
// => [1, 2]
```

See also · [Collection.get()](reading.md#get) · [Collection.redact()](cleaning.md#redact)

## has()

**Collection**

Whether ALL given paths exist (a null value counts as existing). Use isset(`$collection`['path']) to also require a non-null value.

```text
has(Path|array|string|int $key, Path|string|int ...$more): bool
```

```php
return collection(['x' => null])->has('x');
// => true
```

### Check multiple paths with one absent

```php
return collection(['a' => null])->has('a', 'b');
// => false
```

See also · [Collection.get()](reading.md#get) · [Collection.getOrFail()](reading.md#getorfail) · [Collection.getMany()](reading.md#getmany)

## hasKey()

**Collection**

Alias for has().

```text
hasKey(Path|array|string|int $key, Path|string|int ...$more): bool
```

```php
return collection(['x' => null])->hasKey('x');
// => true
```

### Test a nested field

```php
return collection(['user' => ['name' => null]])->hasKey('user.name');
// => true
```

See also · [Collection.has()](reading.md#has) · [Collection.hasAny()](reading.md#hasany) · [Collection.hasAll()](reading.md#hasall)

## hasAny()

**Collection**

Whether at least one of the given paths exists.

```text
hasAny(Path|array|string|int $key, Path|string|int ...$more): bool
```

```php
return collection(['x' => null])->hasAny('x');
// => true
```

### Check multiple paths with one absent

```php
return collection(['a' => null])->hasAny('a', 'b');
// => true
```

See also · [Collection.has()](reading.md#has) · [Collection.hasKey()](reading.md#haskey) · [Collection.hasAll()](reading.md#hasall)

## hasAll()

**Collection**

Alias for has() with several paths.

```text
hasAll(Path|string|int ...$paths): bool
```

```php
return collection(['x' => null])->hasAll('x', 'y');
// => false
```

### Check multiple paths with one absent

```php
return collection(['a' => null])->hasAll('a', 'b');
// => false
```

See also · [Collection.has()](reading.md#has) · [Collection.hasKey()](reading.md#haskey) · [Collection.hasAny()](reading.md#hasany)

## count()

**Collection**

Count items. With a path, count the value there (scalar = 1, missing/null = 0).

```text
count(Path|string|int|null $path = NULL): int
```

```php
return collection(['tags' => [1, 2]])->count('tags');
// => 2
```

### Count a scalar and a missing branch

```php
$row = collection(['id' => 2]);
return [$row->count('id'), $row->count('items')];
// => [1, 0]
```

See also · [LazyCollection.count()](streams.md#count) · [Collection.isEmpty()](reading.md#isempty) · [Collection.isNotEmpty()](reading.md#isnotempty)

## keys()

**Collection** · Returns new collection

Keys of the collection, or of the array at `$path`.

```text
keys(Path|string|int|null $path = NULL): static
```

```php
return collection(['a' => 1, 'b' => 2])->keys()->all();
// => ['a', 'b']
```

### Read nested field names

```php
return collection(['user' => ['id' => 1]])->keys('user')->all();
// => ['id']
```

See also · [LazyCollection.keys()](streams.md#keys) · [Collection.values()](reading.md#values) · [Collection.all()](reading.md#all)

## all()

**Collection**

The underlying array, unchanged.

```text
all(): array
```

```php
return collection([5 => 'a'])->all();
// => [5 => 'a']
```

### Keep numeric gaps after filtering

```php
return collection([1, 2, 3])->reject(fn ($n) => $n === 2)->all();
// => [0 => 1, 2 => 3]
```

See also · [LazyCollection.all()](streams.md#all) · [Collection.keys()](reading.md#keys) · [Collection.values()](reading.md#values)

## values()

**Collection** · Returns new collection

Re-index the collection with consecutive integer keys.

Reindex after filtering when the output must encode as a JSON list.

```text
values(): static
```

```php
return collection([5 => 'a'])->values()->all();
// => ['a']
```

### Reindex a filtered list before JSON output

```php
return collection([1, 2, 3])->filter(fn ($v) => $v > 1)->values()->toJson();
// => '[2,3]'
```

See also · [LazyCollection.values()](streams.md#values) · [Collection.keys()](reading.md#keys) · [Collection.all()](reading.md#all)

## isEmpty()

**Collection**

Whether the collection has no items.

```text
isEmpty(): bool
```

```php
return collection([])->isEmpty();
// => true
```

### Inspect an empty collection

```php
return collection()->isEmpty();
// => true
```

See also · [LazyCollection.isEmpty()](streams.md#isempty) · [Collection.count()](reading.md#count) · [Collection.isNotEmpty()](reading.md#isnotempty)

## isNotEmpty()

**Collection**

Whether the collection has at least one item.

```text
isNotEmpty(): bool
```

```php
return collection([null])->isNotEmpty();
// => true
```

### Inspect an empty collection

```php
return collection()->isNotEmpty();
// => false
```

See also · [LazyCollection.isNotEmpty()](streams.md#isnotempty) · [Collection.count()](reading.md#count) · [Collection.isEmpty()](reading.md#isempty)

## isList()

**Collection**

Whether keys are 0..n-1 in order (array_is_list()).

```text
isList(): bool
```

```php
return collection([1 => 'a'])->isList();
// => false
```

### Inspect an empty collection

```php
return collection()->isList();
// => true
```

See also · [Collection.isAssoc()](reading.md#isassoc)

## isAssoc()

**Collection**

Whether the items are not a list.

```text
isAssoc(): bool
```

```php
return collection(['id' => 2])->isAssoc();
// => true
```

### Inspect an empty collection

```php
return collection()->isAssoc();
// => false
```

See also · [Collection.isList()](reading.md#islist)

## only()

**Collection** · Returns new collection

Keep only the given paths (keys preserved, nested structure kept).

```text
only(mixed $keys, Path|string|int ...$more): static
```

```php
return collection(['id' => 7, 'secret' => 1])->only(['id'])->all();
// => ['id' => 7]
```

### Pass separate paths

```php
return collection(['a' => 1, 'b' => 2, 'c' => 3])->only('a', 'c')->all();
// => ['a' => 1, 'c' => 3]
```

See also · [Collection.pluck()](mapping.md#pluck) · [Collection.select()](reading.md#select) · [Collection.except()](reading.md#except)

## except()

**Collection** · Returns new collection

Remove the given paths (keys preserved). Objects on the path are cloned.

```text
except(mixed $keys, Path|string|int ...$more): static
```

```php
return collection(['id' => 7, 'secret' => 1])->except('secret')->all();
// => ['id' => 7]
```

### Pass separate paths

```php
return collection(['a' => 1, 'b' => 2, 'c' => 3])->except('a', 'c')->all();
// => ['b' => 2]
```

See also · [Collection.pluck()](mapping.md#pluck) · [Collection.select()](reading.md#select) · [Collection.only()](reading.md#only)

## select()

**Collection** · Returns new collection

Keep only the given paths inside every item (keys preserved).

```text
select(mixed $keys, string|int ...$more): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->select('name')->all();
// => [['name' => 'Zoe'], ['name' => 'Ada']]
```

### Keep a nested field on each row

```php
return collection([['user' => ['name' => 'Zoe', 'id' => 7]]])->select(['user.name'])->all();
// => [['user' => ['name' => 'Zoe']]]
```

See also · [Collection.pluck()](mapping.md#pluck) · [Collection.only()](reading.md#only) · [Collection.except()](reading.md#except)

## getMany()

**Collection** · Since 2.1.0

Read several paths together. Pass a list for path keys or a map from output names to paths. The fallback applies to absent paths.

For a map such as `['label' => 'profile.name']`, the output key is `label`.

```text
getMany(array $paths, mixed $default = NULL): array
```

```php
return collection(['id' => 7])->getMany(['id', 'email'], 'unknown');
// => ['id' => 7, 'email' => 'unknown']
```

### Name output fields

```php
return collection(['customer' => ['id' => 5]])->getMany(['buyer' => 'customer.id']);
// => ['buyer' => 5]
```

See also · [Collection.get()](reading.md#get) · [Collection.getOrFail()](reading.md#getorfail) · [Collection.has()](reading.md#has)
