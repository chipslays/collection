# Extensions reference

[All methods](../methods.md) · [Guide](../advanced.md) · [Running examples](../getting-started.md#running-examples)

## proxy()

**Collection** · Class setting

Register a method usable as a higher-order message.

```text
static proxy(string $method): void
```

```php
Collection::macro('labels', fn ($read) => $this->map($read));
Collection::proxy('labels');
return collection([['id' => 1]])->labels->id->all();
// => [1]
```

### Delegate a custom predicate

```php
Collection::macro('matchingRows', fn ($predicate) => $this->filter($predicate));
Collection::proxy('matchingRows');
return collection([['ok' => true], ['ok' => false]])->matchingRows->ok->all();
// => [['ok' => true]]
```

See also · [Collection.__get()](extensions.md#__get)

## __get()

**Collection**

Create a higher-order message proxy for a registered method. `$users`->map->name, `$users`->sum->{'stats.score'}, `$users`->each->save()

```text
__get(string $key): HigherOrderCollectionProxy
```

```php
return collection([['qty' => 2], ['qty' => 4]])->sum->qty;
// => 6
```

See also · [Collection.proxy()](extensions.md#proxy)

## macro()

**Collection** · Class setting

Register a custom macro (extension method) on the class.

```text
static macro(string $name, callable|object $macro): void
```

```php
Collection::macro('doubleTotal', fn () => 2 * $this->sum());
return collection([2, 3])->doubleTotal();
// => 10
```

### Pass an argument to a macro

```php
Collection::macro('plus', fn ($n) => $this->sum() + $n);
return collection([3])->plus(4);
// => 7
```

See also · [Collection.mixin()](extensions.md#mixin) · [Collection.hasMacro()](extensions.md#hasmacro) · [Collection.flushMacros()](extensions.md#flushmacros)

## mixin()

**Collection** · Class setting

Mix all public/protected methods of `$mixin` into the class as macros. Each qualifying method on `$mixin` must return a Closure - that Closure becomes the macro body. Magic methods (__construct etc.) are skipped.

```text
static mixin(object $mixin, bool $replace = true): void
```

```php
Collection::mixin(new class {
    public function total() { return fn () => $this->sum(); }
});
return collection([2, 3])->total();
// => 5
```

### Retain an existing macro

```php
Collection::macro('label', fn () => 'original');
Collection::mixin(new class {
    public function label() { return fn () => 'replacement'; }
}, replace: false);
return collection()->label();
// => 'original'
```

See also · [Collection.macro()](extensions.md#macro) · [Collection.hasMacro()](extensions.md#hasmacro) · [Collection.flushMacros()](extensions.md#flushmacros)

## hasMacro()

**Collection**

Check whether a macro is available on this class (own or inherited).

```text
static hasMacro(string $name): bool
```

```php
Collection::macro('forty', fn () => 40);
return Collection::hasMacro('forty');
// => true
```

### Check an unregistered method

```php
return Collection::hasMacro('missingExample');
// => false
```

See also · [Collection.macro()](extensions.md#macro) · [Collection.mixin()](extensions.md#mixin) · [Collection.flushMacros()](extensions.md#flushmacros)

## flushMacros()

**Collection** · Class setting

Remove all macros registered directly on the current class.

```text
static flushMacros(): void
```

```php
Collection::macro('ten', fn () => 10);
Collection::flushMacros();
return Collection::hasMacro('ten');
// => false
```

### Clear more than one registration

```php
Collection::macro('one', fn () => 1);
Collection::macro('two', fn () => 2);
Collection::flushMacros();
return [Collection::hasMacro('one'), Collection::hasMacro('two')];
// => [false, false]
```

See also · [Collection.macro()](extensions.md#macro) · [Collection.mixin()](extensions.md#mixin) · [Collection.hasMacro()](extensions.md#hasmacro)

## __call()

**Collection**

Handle calls to registered macros on an instance. Closures are bound to `$this` so they can use collection internals. Static closures and closures created from methods are called with the class scope only.

```text
__call(string $method, array $parameters): mixed
```

```php
Collection::macro('doubleTotal', fn () => 2 * $this->sum());
return collection([2, 3])->doubleTotal();
// => 10
```

### Pass an argument to a macro

```php
Collection::macro('plus', fn ($n) => $this->sum() + $n);
return collection([3])->plus(4);
// => 7
```

See also · [Collection.__callStatic()](extensions.md#__callstatic) · [Collection.macro()](extensions.md#macro)

## __callStatic()

**Collection**

Handle static calls to registered macros.

```text
static __callStatic(string $method, array $parameters): mixed
```

```php
Collection::macro('unit', fn () => collection([1]));
return Collection::unit()->all();
// => [1]
```

### Pass parameters to a static macro

```php
Collection::macro('pair', fn ($a, $b) => collection([$a, $b]));
return Collection::pair(1, 2)->all();
// => [1, 2]
```

See also · [Collection.__call()](extensions.md#__call) · [Collection.macro()](extensions.md#macro)
