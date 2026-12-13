# Coming from Laravel

[Docs](README.md) · [Integrations](integrations.md) · [What's new](whats-new.md)

Keep framework objects at the application boundary. Import the package class under an alias if both classes appear in the same file. Review key handling and named arguments before moving an existing chain.

This guide compares `Collection\Collection` with the methods listed in the [Laravel 13 Collections guide](https://laravel.com/docs/13.x/collections#available-methods).

You can convert between the two collection types in a Laravel application.

```php ignore
use Collection\Collection as Rows;
use Illuminate\Support\Collection as LaravelRows;

$rows = Rows::make($laravelCollection);
$labels = $rows->pluck('name', 'id');
$frameworkRows = new LaravelRows($labels->all());
```

This adapter expects an existing Laravel collection. Use `all()` to preserve stored objects and `toArray()` when you want array conversion. Check your model serialization rules before exposing data.

## Try the key semantics in plain PHP

```php
$rows = collection([['user.id' => 9, 'user' => ['id' => 1]]]);
return $rows->pluck(Path::of('user.id'))->all();
// => [9]
```

## Method availability

`Collection` materializes its input at creation. Its `lazy()` method defers subsequent operations. For streaming input use [LazyCollection::make](lazy.md) directly. The lazy API implements a subset of collection methods. The [path guide](paths.md#argument-forms) describes which arguments are paths, how missing values differ from `null`, and which methods mutate the collection.

## Named arguments and signatures

| Method | Laravel | Collection |
|---|---|---|
| `get()`, `pull()`, `value()` | `key:` | `path:` |
| `toJson()`, `toPrettyJson()` | `options:` | `flags:`, plus optional `depth:` |
| `ensure()` | `type:` | `types:` |
| `dot()` | Optional `depth:` limits recursion | Optional `prefix:` prepends a path. Flattening traverses all levels. |
| `doesntContainStrict()` | Second parameter is named `operator:` | Second parameter is named `value:`. Use two positional arguments for the path and value form. |

`make()` and `fromJson()` accept `wildcard:` and `delimiter:` in this package. Laravel 13.x forwards its extra constructor arguments through a variadic parameter.

## Behaviour differences

| Operation | Laravel | Collection |
|---|---|---|
| Direct key access and writes such as `get()`, `has()`, `put()`, `forget()`, and bracket access | Use literal keys | Prefer exact top-level keys, then interpret [paths and wildcards](paths.md). Explicit literal paths can address a nested key even when a top-level key has the same spelling. |
| `get(null)` | Reads the empty-string key | Returns all items |
| `make('[1,2]')` | Keeps the string as one item | Decodes the JSON array. JSON object strings are also decoded. |
| `filter()`, `reject()` | `filter()` accepts a predicate. `reject()` accepts a predicate or a value to compare. | Both accept where-style conditions. For example, `reject('active')` removes items with a truthy `active` path and `filter('role', 'admin')` compares the path value strictly. |
| `when()`, `unless()` | May return the callback result. Calls without callbacks support higher-order conditionals. | Return a collection. A callback returning a compatible collection changes the rest of the chain. Other callback results keep the current collection. |
| JSON encoding errors | Follow the flags passed to PHP's `json_encode()` | Enable `JSON_THROW_ON_ERROR` by default |
| Built-in functions as callbacks to methods such as `map()` | Receive the item and its key | Non-variadic built-ins receive only the arguments they require, with a minimum of one. For example, `map('trim')` passes just the value. |
| `sole()`, `firstOrFail()` | Use exceptions in the `Illuminate\Support` namespace | Use exceptions in the `Collection\Exceptions` namespace |

Collection also adds a `Randomizer` to `random()` and `shuffle()`, key-preservation options to `slice()` and `reverse()`, sort flags to `unique()` and `median()`, and a rounding mode to `percentage()`. `mode()` supports arrays and objects, including closures. Laravel 13.x also accepts `SortDirection` in sorting APIs where this package uses booleans or direction strings.

## Extra methods

- recursive descent `**.email` in methods that take a path
- reshaping: `rename`, `renameStrict`, `remap`, `remapStrict`, `cast`, `castUsing`
- paths: literal and parsed `Path` objects, `matchPaths`, `set` with `overwrite: false`, `hasAll`, `hasKey`, `remove`, `collect('path')`, `count('path')`, `keys('path')`, `mapPath`, `evolve`, `find`
- items: `filterMap`, `mapKeys`, `firstKey`, `lastKey`, `insert`, `copy`, `clear`, `isList`, `isAssoc`
- filters: `whereContains`, `whereStartsWith`, `whereEndsWith`, `whereMatches`
- aggregates: `product`, `minBy`, `maxBy`, `standardDeviation`
- structure: `toTree`, `transpose`, `unzip`, `scan`, `joinBy`, `symmetricDiff`, `paginate`, `ksort`
