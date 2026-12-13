# Filtering reference

[All methods](../methods.md) · [Guide](../filtering.md) · [Running examples](../getting-started.md#running-examples)

## filter()

**Collection** · Returns new collection

Keep items passing the test. Without arguments removes falsy items. Same arguments as where(), except that ('path', `$value`) compares strictly (===). Use where() for Laravel's loose comparison.

The surviving rows retain their keys. Call `values()` before emitting a JSON list.

```text
filter(mixed $callback = NULL, mixed $operator = NULL, mixed $value = NULL): static
```

```php
return collection([1, 2, 3])->filter(fn ($n) => $n % 2 === 1)->all();
// => [0 => 1, 2 => 3]
```

### Use PHP truthiness without a predicate

```php
return collection([0, '0', false, null, 2])->filter()->all();
// => [4 => 2]
```

### Compare a field against a typed value

```php
return collection([['x' => 1], ['x' => '1']])->filter('x', 1)->toArray();
// => [['x' => 1]]
```

### Use an operator on a nested field

```php
return collection([['a' => ['qty' => 3]], ['a' => ['qty' => 1]]])
    ->filter('a.qty', '>=', 2)->toArray();
// => [['a' => ['qty' => 3]]]
```

### Test a field for truthiness

```php
return collection([['paid' => true], ['paid' => false]])->filter('paid')->all();
// => [['paid' => true]]
```

See also · [LazyCollection.filter()](streams.md#filter) · [Collection.filterMap()](mapping.md#filtermap) · [Collection.map()](mapping.md#map)

## reject()

**Collection** · Returns new collection

Remove items passing the test. Without arguments removes truthy items.

```text
reject(mixed $callback = NULL, mixed $operator = NULL, mixed $value = NULL): static
```

```php
return collection([1, 2, 3])->reject(fn ($n) => $n % 2 === 1)->all();
// => [1 => 2]
```

### Use PHP truthiness without a predicate

```php
return collection([0, '0', false, null, 2])->reject()->all();
// => [0, '0', false, null]
```

### Compare a field against a typed value

```php
return collection([['x' => 1], ['x' => '1']])->reject('x', 1)->toArray();
// => [1 => ['x' => '1']]
```

### Use an operator on a nested field

```php
return collection([['a' => ['qty' => 3]], ['a' => ['qty' => 1]]])
    ->reject('a.qty', '>=', 2)->toArray();
// => [1 => ['a' => ['qty' => 1]]]
```

### Test a field for truthiness

```php
return collection([['paid' => true], ['paid' => false]])->reject('paid')->all();
// => [1 => ['paid' => false]]
```

See also · [LazyCollection.reject()](streams.md#reject) · [Collection.filter()](filtering.md#filter) · [Collection.partition()](filtering.md#partition)

## where()

**Collection** · Returns new collection

Keep items matching a where()-style condition.

Two arguments use loose comparison. Pass `===` as the operator for strict comparison.

```text
where(mixed $key, mixed $operator = NULL, mixed $value = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->where('id', '>', 1)->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

### Compare a field against a typed value

```php
return collection([['x' => 1], ['x' => '1']])->where('x', 1)->toArray();
// => [['x' => 1], ['x' => '1']]
```

### Use an operator on a nested field

```php
return collection([['a' => ['qty' => 3]], ['a' => ['qty' => 1]]])
    ->where('a.qty', '>=', 2)->toArray();
// => [['a' => ['qty' => 3]]]
```

### Test a field for truthiness

```php
return collection([['paid' => true], ['paid' => false]])->where('paid')->all();
// => [['paid' => true]]
```

### Use a custom predicate

```php
return collection([1, 2, 3])->where(fn ($n) => $n % 2 === 0)->all();
// => [1 => 2]
```

See also · [LazyCollection.where()](streams.md#where) · [Collection.whereStrict()](filtering.md#wherestrict) · [Collection.whereHas()](filtering.md#wherehas)

## whereStrict()

**Collection** · Returns new collection

Keep items whose value at `$key` is strictly equal (===) to `$value`.

```text
whereStrict(mixed $key, mixed $value): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereStrict('id', '1')->all();
// => []
```

See also · [LazyCollection.whereStrict()](streams.md#wherestrict) · [Collection.where()](filtering.md#where) · [Collection.whereHas()](filtering.md#wherehas)

## whereIn()

**Collection** · Returns new collection

Keep items whose value at `$key` is in `$values` (loose by default).

```text
whereIn(mixed $key, iterable $values, bool $strict = false): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereIn('id', ['1', 2])->all();
// => [['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']]
```

### Opt into strict matching

```php
return collection([['id' => 1], ['id' => '1']])->whereIn('id', [1], strict: true)->all();
// => [['id' => 1]]
```

See also · [LazyCollection.whereIn()](streams.md#wherein) · [Collection.whereInStrict()](filtering.md#whereinstrict) · [Collection.whereNotIn()](filtering.md#wherenotin) · [Collection.whereNotInStrict()](filtering.md#wherenotinstrict)

## whereInStrict()

**Collection** · Returns new collection

Keep items whose value at `$key` is in `$values`, compared strictly.

```text
whereInStrict(mixed $key, iterable $values): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereInStrict('id', ['1', 2])->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

See also · [LazyCollection.whereInStrict()](streams.md#whereinstrict) · [Collection.whereIn()](filtering.md#wherein) · [Collection.whereNotIn()](filtering.md#wherenotin) · [Collection.whereNotInStrict()](filtering.md#wherenotinstrict)

## whereNotIn()

**Collection** · Returns new collection

Keep items whose value at `$key` is not in `$values` (loose by default).

```text
whereNotIn(mixed $key, iterable $values, bool $strict = false): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereNotIn('id', ['1', 2])->all();
// => []
```

### Opt into strict matching

```php
return collection([['id' => 1], ['id' => '1']])->whereNotIn('id', [1], strict: true)->all();
// => [1 => ['id' => '1']]
```

See also · [LazyCollection.whereNotIn()](streams.md#wherenotin) · [Collection.whereIn()](filtering.md#wherein) · [Collection.whereInStrict()](filtering.md#whereinstrict) · [Collection.whereNotInStrict()](filtering.md#wherenotinstrict)

## whereNotInStrict()

**Collection** · Returns new collection

Keep items whose value at `$key` is not in `$values`, compared strictly.

```text
whereNotInStrict(mixed $key, iterable $values): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereNotInStrict('id', ['1', 2])->all();
// => [['id' => 1, 'name' => 'Zoe']]
```

See also · [LazyCollection.whereNotInStrict()](streams.md#wherenotinstrict) · [Collection.whereIn()](filtering.md#wherein) · [Collection.whereInStrict()](filtering.md#whereinstrict) · [Collection.whereNotIn()](filtering.md#wherenotin)

## wherePresent()

**Collection** · Returns new collection · Since 2.1.0

Keep rows with at least one match, including explicit nulls.

```text
wherePresent(Path|array|string|int $path): static
```

```php
return collection([['x' => null], [], ['x' => 0]])->wherePresent('x')->all();
// => [0 => ['x' => null], 2 => ['x' => 0]]
```

See also · [LazyCollection.wherePresent()](streams.md#wherepresent) · [Collection.whereMissing()](filtering.md#wheremissing) · [Collection.whereNull()](filtering.md#wherenull) · [Collection.whereNotNull()](filtering.md#wherenotnull)

## whereMissing()

**Collection** · Returns new collection · Since 2.1.0

Keep rows without a match.

```text
whereMissing(Path|array|string|int $path): static
```

```php
return collection([['x' => null], [], ['x' => 0]])->whereMissing('x')->all();
// => [1 => []]
```

See also · [LazyCollection.whereMissing()](streams.md#wheremissing) · [Collection.wherePresent()](filtering.md#wherepresent) · [Collection.whereNull()](filtering.md#wherenull) · [Collection.whereNotNull()](filtering.md#wherenotnull)

## whereNull()

**Collection** · Returns new collection

Keep items whose value at `$key` is null or missing. Without `$key`, items that are null.

Chain `wherePresent()` first to exclude absent fields.

```text
whereNull(mixed $key = NULL): static
```

```php
return collection([['x' => null], [], ['x' => 0]])->whereNull('x')->all();
// => [['x' => null], []]
```

### Filter scalar items directly

```php
return collection([0, null, ''])->whereNull()->all();
// => [1 => null]
```

See also · [LazyCollection.whereNull()](streams.md#wherenull) · [Collection.wherePresent()](filtering.md#wherepresent) · [Collection.whereMissing()](filtering.md#wheremissing) · [Collection.whereNotNull()](filtering.md#wherenotnull)

## whereNotNull()

**Collection** · Returns new collection

Keep items whose value at `$key` exists and is not null.

```text
whereNotNull(mixed $key = NULL): static
```

```php
return collection([['x' => null], [], ['x' => 0]])->whereNotNull('x')->all();
// => [2 => ['x' => 0]]
```

### Filter scalar items directly

```php
return collection([0, null, ''])->whereNotNull()->all();
// => [0 => 0, 2 => '']
```

See also · [LazyCollection.whereNotNull()](streams.md#wherenotnull) · [Collection.wherePresent()](filtering.md#wherepresent) · [Collection.whereMissing()](filtering.md#wheremissing) · [Collection.whereNull()](filtering.md#wherenull)

## whereBetween()

**Collection** · Returns new collection

Keep items whose value at `$key` is within [min, max] (inclusive).

```text
whereBetween(mixed $key, iterable $values): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereBetween('id', [2, 5])->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

### Test both range endpoints

```php
return collection([['x' => 1], ['x' => 3]])->whereBetween('x', [1, 3])->all();
// => [['x' => 1], ['x' => 3]]
```

See also · [Collection.whereNotBetween()](filtering.md#wherenotbetween)

## whereNotBetween()

**Collection** · Returns new collection

Keep items whose value at `$key` is outside [min, max].

```text
whereNotBetween(mixed $key, iterable $values): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereNotBetween('id', [2, 5])->all();
// => [['id' => 1, 'name' => 'Zoe']]
```

### Test both range endpoints

```php
return collection([['x' => 1], ['x' => 3]])->whereNotBetween('x', [1, 3])->all();
// => []
```

See also · [Collection.whereBetween()](filtering.md#wherebetween)

## whereInstanceOf()

**Collection** · Returns new collection

Keep items (or values at `$path`) that are instances of the given class(es).

```text
whereInstanceOf(array|string $type, mixed $path = NULL): static
```

```php
return collection([new stdClass(), 2])->whereInstanceOf(stdClass::class)->count();
// => 1
```

### Inspect a nested object

```php
return collection([['data' => new stdClass()]])->whereInstanceOf(stdClass::class, 'data')->count();
// => 1
```

See also · [Collection.ensure()](pipelines.md#ensure)

## whereContains()

**Collection** · Returns new collection

Keep items whose string value at `$path` contains `$needle`.

```text
whereContains(mixed $path, string $needle, bool $ignoreCase = false, ?string $encoding = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereContains('name', 'd')->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

### Ignore case for a substring

```php
return collection([['name' => 'Ada']])->whereContains('name', 'DA', ignoreCase: true)->all();
// => [['name' => 'Ada']]
```

See also · [Collection.whereStartsWith()](filtering.md#wherestartswith) · [Collection.whereEndsWith()](filtering.md#whereendswith) · [Collection.whereMatches()](filtering.md#wherematches)

## whereStartsWith()

**Collection** · Returns new collection

Keep items whose string value at `$path` starts with `$prefix`.

```text
whereStartsWith(mixed $path, string $prefix, bool $ignoreCase = false, ?string $encoding = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereStartsWith('name', 'a', ignoreCase: true)->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

### Match a case-sensitive prefix

```php
return collection([['name' => 'Ada']])->whereStartsWith('name', 'a')->all();
// => []
```

See also · [Collection.whereContains()](filtering.md#wherecontains) · [Collection.whereEndsWith()](filtering.md#whereendswith) · [Collection.whereMatches()](filtering.md#wherematches)

## whereEndsWith()

**Collection** · Returns new collection

Keep items whose string value at `$path` ends with `$suffix`.

```text
whereEndsWith(mixed $path, string $suffix, bool $ignoreCase = false, ?string $encoding = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereEndsWith('name', 'e')->all();
// => [['id' => 1, 'name' => 'Zoe']]
```

### Ignore case for a substring

```php
return collection([['name' => 'Ada']])->whereEndsWith('name', 'DA', ignoreCase: true)->all();
// => [['name' => 'Ada']]
```

See also · [Collection.whereContains()](filtering.md#wherecontains) · [Collection.whereStartsWith()](filtering.md#wherestartswith) · [Collection.whereMatches()](filtering.md#wherematches)

## whereMatches()

**Collection** · Returns new collection

Keep items whose string value at `$path` matches a PCRE pattern. `$offset` is passed to preg_match() (byte offset where matching starts).

Invalid patterns raise `InvalidArgumentException`.

```text
whereMatches(mixed $path, string $pattern, int $offset = 0): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->whereMatches('name', '/^A/')->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

### Begin matching at a byte offset

```php
return collection([['code' => 'A7']])->whereMatches('code', '/[0-9]/', offset: 1)->all();
// => [['code' => 'A7']]
```

See also · [Collection.whereContains()](filtering.md#wherecontains) · [Collection.whereStartsWith()](filtering.md#wherestartswith) · [Collection.whereEndsWith()](filtering.md#whereendswith)

## partition()

**Collection** · Returns new collection

Split into [passing, failing] collections (keys preserved).

```text
partition(mixed $key, mixed $operator = NULL, mixed $value = NULL): static
```

```php
return collection([1, 2, 3])->partition(fn ($n) => $n % 2 === 1)->all();
// => [[0 => 1, 2 => 3], [1 => 2]]
```

### Compare a field against a typed value

```php
return collection([['x' => 1], ['x' => '1']])->partition('x', 1)->toArray();
// => [[['x' => 1], ['x' => '1']], []]
```

### Use an operator on a nested field

```php
return collection([['a' => ['qty' => 3]], ['a' => ['qty' => 1]]])
    ->partition('a.qty', '>=', 2)->toArray();
// => [[['a' => ['qty' => 3]]], [1 => ['a' => ['qty' => 1]]]]
```

See also · [Collection.filter()](filtering.md#filter) · [Collection.reject()](filtering.md#reject)

## firstWhere()

**Collection**

First item matching where()-style arguments, or null.

The two-argument form compares loosely. Use an explicit operator when types matter.

```text
firstWhere(mixed $key, mixed $operator = NULL, mixed $value = NULL): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->firstWhere('id', '>', 1);
// => ['id' => 2, 'name' => 'Ada']
```

### Use a custom predicate

```php
return collection([1, 2, 3])->firstWhere(fn ($n) => $n % 2 === 0);
// => 2
```

See also · [LazyCollection.firstWhere()](streams.md#firstwhere) · [Collection.first()](finding.md#first) · [Collection.firstOrFail()](finding.md#firstorfail) · [Collection.sole()](finding.md#sole)

## containsStrict()

**Collection**

Strict variant of contains(): ('value'), (callable) or ('path', `$value`).

```text
containsStrict(mixed $key, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->containsStrict('id', '1');
// => false
```

### Compare a scalar against numeric strings

```php
return collection(['1'])->containsStrict(1);
// => false
```

See also · [Collection.contains()](finding.md#contains) · [Collection.some()](finding.md#some) · [Collection.doesntContain()](finding.md#doesntcontain) · [Collection.doesntContainStrict()](filtering.md#doesntcontainstrict)

## doesntContainStrict()

**Collection**

Whether the collection does not contain the value, compared strictly.

```text
doesntContainStrict(mixed $key, mixed $value = NULL): bool
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->doesntContainStrict('id', '1');
// => true
```

### Compare a scalar against numeric strings

```php
return collection(['1'])->doesntContainStrict(1);
// => true
```

See also · [Collection.contains()](finding.md#contains) · [Collection.containsStrict()](filtering.md#containsstrict) · [Collection.some()](finding.md#some) · [Collection.doesntContain()](finding.md#doesntcontain)

## whereHas()

**Collection** · Returns new collection · Since 2.1.0

Keep parents whose nested collection passes a query or contains a matching child.

For example, `whereHas('orders', 'paid', true)` keeps a parent if any order is paid.

```text
whereHas(Path|array|string|int $path, mixed ...$condition): static
```

```php
return collection([['tags' => ['a']], ['tags' => []]])->whereHas('tags.*')->all();
// => [['tags' => ['a']]]
```

### Test the child collection as a whole

```php
return collection([['tags' => [1]], ['tags' => [2, 3]]])
    ->whereHas('tags', fn ($children) => $children->count() > 1)->all();
// => [1 => ['tags' => [2, 3]]]
```

See also · [LazyCollection.whereHas()](streams.md#wherehas) · [Collection.where()](filtering.md#where) · [Collection.whereStrict()](filtering.md#wherestrict)
