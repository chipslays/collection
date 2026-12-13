<h1 align="center">Collection 📁</h1>

<p align="center">
  One fluent API for PHP arrays, objects and streams.
</p>

<p align="center">
  <a href="https://packagist.org/packages/collection/collection"><img src="https://img.shields.io/packagist/v/collection/collection" alt="Latest version"></a>
  <a href="https://github.com/chipslays/collection/actions/workflows/php.yml"><img src="https://github.com/chipslays/collection/actions/workflows/php.yml/badge.svg" alt="Tests"></a>
  <a href="https://packagist.org/packages/collection/collection"><img src="https://img.shields.io/packagist/php-v/collection/collection" alt="PHP version"></a>
  <a href="https://packagist.org/packages/collection/collection"><img src="https://img.shields.io/packagist/dt/collection/collection" alt="Downloads"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/packagist/l/collection/collection" alt="License"></a>
</p>

---

Get active users’ names in alphabetical order, keyed by ID.

```php
$users = collection([
    ['id' => 7, 'active' => true, 'profile' => ['name' => 'Zoe']],
    ['id' => 2, 'active' => false, 'profile' => ['name' => 'Ben']],
    ['id' => 9, 'active' => true, 'profile' => ['name' => 'Ada']],
]);

$names = $users
    ->where('active')
    ->sortBy('profile.name')
    ->pluck('profile.name', 'id')
    ->all();

// [9 => 'Ada', 7 => 'Zoe']
```

Need all names in input order? One wildcard path does it.

```php
$users->get('*[id].profile.name');
// [7 => 'Zoe', 2 => 'Ben', 9 => 'Ada']
```

## Why Collection

- **Paths everywhere.** Read, update or remove nested values with `user.address.city`, `users.*.email` or `**.email`. Reuse the same syntax for filtering, grouping and aggregation.
- **Lazy pipelines.** Read [text files](docs/lazy.md#lines), [CSV and TSV](docs/lazy.md#csv) or generators one record at a time. Filter, transform and batch rows as they arrive.
- **Explicit checks.** Distinguish missing fields from `null` with `wherePresent()` and `whereMissing()`. Require a match with `getOrFail()` or reject duplicate keys with `keyByOrFail()`.
- **Reshape records.** Pick and rename fields with `remap()`, convert types with `cast()` and turn a nested list into individual rows with `expand()`.
- **A familiar Laravel-style API.** Use methods such as `map`, `filter`, `groupBy` and `chunkBy` in standalone PHP. [Laravel compatibility guide](docs/laravel.md)
- **Predictable updates.** Transformations return a new collection. See [which methods change data in place](docs/getting-started.md#new-collection-or-in-place).

---

## Installation

Requires PHP 8.4+ with `mbstring` and JSON support. No other Composer packages are required at runtime.

```bash
composer require collection/collection
```

```php
use Collection\Collection;

$c = new Collection($array);
$c = Collection::make($arrayOrJsonOrIterable);
$c = collection($array); // global helper
```

---

## Documentation

[What's new in 2.1.0](CHANGELOG.md#210) · [2.0.0 documentation](https://github.com/chipslays/collection/tree/2.0.0/docs)

| Section | Description |
|---|---|
| [Getting Started](docs/getting-started.md) | creating collections, conventions, exceptions, subclassing |
| [Paths: Dot-Notation & Wildcards](docs/paths.md) | `user.name`, `users.*.email`, `**.email`, [reusable paths](docs/paths.md#building-and-parsing-paths) |
| [Lazy Collections](docs/lazy.md) | `lines`, `csv`, generators, bounded batches and replay |
| [Reading, Writing & Converting](docs/reading-writing.md) | `get`, `getMany`, `set`, `redact`, `diffPaths`, `toJson`… |
| [Filtering & Finding](docs/filtering.md) | `where`, `whereHas`, `filter`, `first`, `sole`, `contains`, `unique`… |
| [Transforming](docs/transforming.md) | `map`, `pluck`, `compact`, `expand`, `mapPath`, `flatten`, `toTree`, `reduce`… |
| [Reshaping: rename, remap & cast](docs/reshaping.md) | move keys, build new structures with `remap` and `remapStrict`, convert types |
| [Sorting & Grouping](docs/sorting-grouping.md) | `sortBy`, `groupBy`, `keyBy`, `countBy`, `partition` |
| [Aggregates](docs/aggregates.md) | `sum`, `avg`, `median`, `mode`, `percentage`… |
| [Slicing, Chunking & Randomness](docs/slicing.md) | `slice`, `chunk`, `paginate`, `sliding`, `random`… |
| [Combining Collections](docs/combining.md) | `merge`, `defaults`, `defaultsRecursive`, `diff`, `zip`, `joinBy`, `leftJoinBy`, `semiJoinBy`, `antiJoinBy`… |
| [Pipelines, Macros & Debugging](docs/pipelines.md) | `pipe`, `when`, higher-order messages, macros, `dump` |
| [Coming from Laravel](docs/laravel.md) | what is the same and what is different |

**[All methods at a glance 👉](docs/README.md#all-methods)**

---

## Contributing

```bash
composer test # Pest
composer analyse # PHPStan
composer bench # local timing and peak memory
composer bench:lazy # one million records with a 32 MiB limit
```

Issues and pull requests are welcome!

## License

MIT - see [LICENSE.md](LICENSE.md).
