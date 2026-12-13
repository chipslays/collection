# Conditions reference

[All methods](../methods.md) · [Guide](../pipelines.md) · [Running examples](../getting-started.md#running-examples)

## when()

**Collection**

Run `$callback` when `$value` is truthy, otherwise `$default` (when given). `$value` may be a Closure - it receives the collection and its result is the condition.

```text
when(mixed $value = NULL, ?callable $callback = NULL, ?callable $default = NULL): static
```

```php
return collection([1])->when(true, fn ($c) => $c->push(2))->all();
// => [1, 2]
```

### Choose an explicit fallback branch

```php
return collection([1])->when(false, fn ($c) => $c->push(2), fn ($c) => $c->push(3))->all();
// => [1, 3]
```

See also · [Collection.unless()](conditions.md#unless)

## unless()

**Collection**

Run `$callback` when `$value` is falsy, otherwise `$default` (when given).

```text
unless(mixed $value = NULL, ?callable $callback = NULL, ?callable $default = NULL): static
```

```php
return collection([1])->unless(true, fn ($c) => $c->push(2))->all();
// => [1]
```

### Choose an explicit fallback branch

```php
return collection([1])->unless(false, fn ($c) => $c->push(2), fn ($c) => $c->push(3))->all();
// => [1, 2]
```

See also · [Collection.when()](conditions.md#when)

## whenEmpty()

**Collection**

Run `$callback` when the collection is empty.

```text
whenEmpty(callable $callback, ?callable $default = NULL): static
```

```php
return collection([])->whenEmpty(fn ($c) => $c->push(1))->all();
// => [1]
```

### Handle both branches

```php
return collection([])->whenEmpty(fn ($c) => $c->push('yes'), fn ($c) => $c->push('no'))->all();
// => ['yes']
```

See also · [Collection.unlessNotEmpty()](conditions.md#unlessnotempty) · [Collection.whenNotEmpty()](conditions.md#whennotempty) · [Collection.unlessEmpty()](conditions.md#unlessempty)

## whenNotEmpty()

**Collection**

Run `$callback` when the collection is not empty.

```text
whenNotEmpty(callable $callback, ?callable $default = NULL): static
```

```php
return collection([1])->whenNotEmpty(fn ($c) => $c->push(2))->all();
// => [1, 2]
```

### Handle both branches

```php
return collection([])->whenNotEmpty(fn ($c) => $c->push('yes'), fn ($c) => $c->push('no'))->all();
// => ['no']
```

See also · [Collection.whenEmpty()](conditions.md#whenempty) · [Collection.unlessNotEmpty()](conditions.md#unlessnotempty) · [Collection.unlessEmpty()](conditions.md#unlessempty)

## unlessEmpty()

**Collection**

Run `$callback` unless the collection is empty (same as whenNotEmpty()).

```text
unlessEmpty(callable $callback, ?callable $default = NULL): static
```

```php
return collection([1])->unlessEmpty(fn ($c) => $c->push(2))->all();
// => [1, 2]
```

### Handle both branches

```php
return collection([])->unlessEmpty(fn ($c) => $c->push('yes'), fn ($c) => $c->push('no'))->all();
// => ['no']
```

See also · [Collection.whenEmpty()](conditions.md#whenempty) · [Collection.unlessNotEmpty()](conditions.md#unlessnotempty) · [Collection.whenNotEmpty()](conditions.md#whennotempty)

## unlessNotEmpty()

**Collection**

Run `$callback` unless the collection is not empty (same as whenEmpty()).

```text
unlessNotEmpty(callable $callback, ?callable $default = NULL): static
```

```php
return collection([])->unlessNotEmpty(fn ($c) => $c->push(1))->all();
// => [1]
```

### Handle both branches

```php
return collection([])->unlessNotEmpty(fn ($c) => $c->push('yes'), fn ($c) => $c->push('no'))->all();
// => ['yes']
```

See also · [Collection.whenEmpty()](conditions.md#whenempty) · [Collection.whenNotEmpty()](conditions.md#whennotempty) · [Collection.unlessEmpty()](conditions.md#unlessempty)
