# Getting started

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

Turn a list of orders into a report in a few steps. Choose `Collection` when your working set fits in memory and you need random access, joins or sorting. Choose [LazyCollection](lazy.md) when input arrives over time or a small preview is enough.

## Installation

Use PHP 8.4 or newer in the 8.x series with JSON and mbstring. Run this in the directory containing your Composer project.

```sh
composer require collection/collection
```

For a source checkout of 2.1.0, use `composer install` in the checkout. Examples marked 2.1.0 require that version or later. Check your installed version with `composer show collection/collection`.

## Running examples

Save this bootstrap as `example.php` next to `vendor/`. Append one example at a time. Each example returns its result, so the runner below prints even false, null and empty arrays.

```php ignore
<?php
declare(strict_types=1);

require __DIR__.'/vendor/autoload.php';

use Collection\Collection;
use Collection\LazyCollection;
use Collection\Path;
```

```sh
php -r "var_export(require 'example.php');"
```

The `// =>` line shows the expected value in short PHP notation. Nested collections are displayed as arrays and line breaks as `\n`. A framework with Composer already loaded only needs the relevant imports. Skip any repeated import from a homepage demo.

## Your first pipeline

```php
$orders = collection([
    ['paid' => true, 'currency' => 'EUR', 'cents' => 150],
    ['paid' => false, 'currency' => 'EUR', 'cents' => 300],
    ['paid' => true, 'currency' => 'USD', 'cents' => 90],
]);
return $orders->where('paid')->groupBy('currency')
    ->map(fn ($group) => $group->sum('cents'))->all();
// => ['EUR' => 150, 'USD' => 90]
```

Read from left to right. `where` tests each row, `groupBy` builds a collection for each currency, then `map` converts each group to a total. A missing currency would become an empty-string key. Validate identifiers before reporting.

## Creating a collection

Use `collection($items)` for a short local expression or `Collection::make($items)` to make the class explicit. Iterables are consumed immediately. Use `wrap` to put a single scalar in a collection, `fromJson` to require a JSON array or object, and `range` or `times` for generated input.

```php
return Collection::wrap('php')->all();
// => ['php']
```

## Conventions

### New collection or in-place

`map`, `filter`, `sortBy` and `values` return another collection. Assign or return the result. `set`, `put`, `getOrPut`, `forget`, `remove`, `pull`, `push`, `add`, `prepend`, `unshift`, `pop`, `shift`, `splice`, `clear`, `transform` and bracket writes can change the receiver. `escapeWhenCastingToString` changes its string conversion setting. A callback can always mutate an object it receives.

```php
$c = collection([1]);
$copy = $c->copy()->push(2);
return [$c->all(), $copy->all()];
// => [[1], [1, 2]]
```

<a id="keys-are-preserved" name="keys-are-preserved"></a>

<a id="callbacks" name="callbacks"></a>

### Keys and callbacks

Most row callbacks receive the value followed by its key. `mapKeys` reverses that order. A reduction receives the carry first. Numeric keys can have gaps after filtering. Call `values()` at the boundary where a list is required.

```php
return collection([3 => 2])->map(fn ($n, $key) => $n * $key)->all();
// => [3 => 6]
```

<a id="missing-paths-read-as-null" name="missing-paths-read-as-null"></a>

### Conditions (where-style arguments)

`where`, `filter`, `reject`, `contains`, `every`, `firstWhere`, `firstOrFail`, `sole`, `hasSole`, `hasMany` and `partition` accept the same forms:

| Arguments | Meaning |
|---|---|
| `(fn($item, $key) => bool)` | the callback decides |
| `('path')` | value at path is truthy |
| `('path', $value)` | value at path `==` `$value` (`filter`/`reject`: `===`) |
| `('path', $operator, $value)` | `=` `==` `===` `!=` `<>` `!==` `<` `>` `<=` `>=` `<=>` |

An unknown operator throws `InvalidArgumentException`.

## Exceptions

| Exception | Thrown by | Extends |
|---|---|---|
| `Collection\Exceptions\ItemNotFoundException` | `sole()`, `firstOrFail()`, `getOrFail()`, `remapStrict()` | `UnderflowException` → `RuntimeException` |
| `Collection\Exceptions\MultipleItemsFoundException` | `sole()` (has `getCount()`) | `OverflowException` → `RuntimeException` |
| `InvalidArgumentException` | invalid or duplicate `keyByOrFail()` key, conflicting `remapStrict()` targets, invalid strict cast, bad operator, bad pattern, invalid sizes/steps, bad wildcard/delimiter, scalar JSON | |
| `UnexpectedValueException` | `ensure()`, `reduceSpread()` | |
| `JsonException` | invalid JSON in `make()`/`fromJson()`/`toJson()` | |

For CSV, catch `Collection\Exceptions\CsvException` around iteration. See [recovery options](lazy.md#handling-uneven-records).

## PHPDoc types

`Collection<TKey, TValue>` describes keys and values. With an input typed as `array<string, User>`, a filter preserves both types. Mapping users to names changes the value type to string. Reindexing with `values()` changes keys to integers.

## Extending the class

Read [custom casters, macros and subclass rules](advanced.md). For exact parameter names see the [method index](methods.md).


## Quick reference

- <a id="make" name="make"></a>[make()](reference/creation.md#make)
- <a id="fromjson" name="fromjson"></a>[fromJson()](reference/creation.md#fromjson)
- <a id="wrap-unwrap-empty" name="wrap-unwrap-empty"></a>[wrap()](reference/creation.md#wrap) · [unwrap()](reference/creation.md#unwrap) · [empty()](reference/creation.md#empty)
- <a id="times-range" name="times-range"></a>[times()](reference/creation.md#times) · [range()](reference/creation.md#range)
