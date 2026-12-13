# Pipelines and side effects

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Pipe reference](reference/pipelines.md) · [Conditions](reference/conditions.md) · [Extensions](advanced.md)

## Iterating

```php
$seen = [];
collection([1, 2, 3])->each(function ($n) use (&$seen) {
    $seen[] = $n;
    return $n < 2;
});
return $seen;
// => [1, 2]
```

Return false to stop. Use `map` for producing new values. Use `eachSpread` when each row is a tuple of arguments.

## Pipelines

```php
$log = new ArrayObject();
$total = collection([1, 2])->tap(fn ($c) => $log->append($c->count()))->sum();
return [$log[0], $total];
// => [2, 3]
```

`tap` inspects the current collection and keeps it in the pipeline. `pipe` returns the callback result. `pipeThrough` passes that result to the next function. `pipeInto` constructs an object with the collection.

## Conditions

```php
return collection([1])->when(true, fn ($c) => $c->push(2))->all();
// => [1, 2]
```

`when` runs its callback for a truthy condition. `unless` inverts the decision. Supply a fallback callback for the other branch. Returning a compatible collection changes the rest of the chain. For a scalar result use `pipe`.

## Validation

`ensure` checks each value against the requested type or list of types. It throws `UnexpectedValueException` on a mismatch. It does not convert values. Use [cast](reshaping.md#cast) for conversions.

## Higher-order messages

```php
return collection([['qty' => 2], ['qty' => 4]])->sum->qty;
// => 6
```

A registered proxy delegates property access to each item. Use an explicit callback for more complex calculations.

## Macros

```php
Collection::macro('doubleTotal', fn () => 2 * $this->sum());
return collection([2, 3])->doubleTotal();
// => 10
```

Registrations affect the class for the rest of the process. See [worker and test isolation](advanced.md#macros).

## Debugging

`dump` shows the current items and continues. `dd` terminates execution. Install Symfony VarDumper for formatted output. Keep secrets out of diagnostics with [redact](reference/cleaning.md#redact).


## Quick reference

- <a id="each" name="each"></a>[each()](reference/mapping.md#each)
- <a id="eachspread" name="eachspread"></a>[eachSpread()](reference/mapping.md#eachspread)
- <a id="pipe" name="pipe"></a>[pipe()](reference/pipelines.md#pipe)
- <a id="pipeinto" name="pipeinto"></a>[pipeInto()](reference/pipelines.md#pipeinto)
- <a id="pipethrough" name="pipethrough"></a>[pipeThrough()](reference/pipelines.md#pipethrough)
- <a id="tap" name="tap"></a>[tap()](reference/pipelines.md#tap)
- <a id="when--unless" name="when--unless"></a>[when()](reference/conditions.md#when) · [unless()](reference/conditions.md#unless)
- <a id="whenempty--whennotempty--unlessempty--unlessnotempty" name="whenempty--whennotempty--unlessempty--unlessnotempty"></a>[whenEmpty()](reference/conditions.md#whenempty) · [whenNotEmpty()](reference/conditions.md#whennotempty) · [unlessEmpty()](reference/conditions.md#unlessempty) · [unlessNotEmpty()](reference/conditions.md#unlessnotempty)
- <a id="ensure" name="ensure"></a>[ensure()](reference/pipelines.md#ensure)
