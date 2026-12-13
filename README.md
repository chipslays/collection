<h1 align="center">Collection</h1>

<p align="center">
  Work with PHP arrays, nested objects and streams in one fluent pipeline.
</p>

<p align="center">
  <a href="https://packagist.org/packages/collection/collection"><img src="https://img.shields.io/packagist/v/collection/collection" alt="Latest version"></a>
  <a href="https://github.com/chipslays/collection/actions/workflows/php.yml"><img src="https://github.com/chipslays/collection/actions/workflows/php.yml/badge.svg" alt="Tests"></a>
  <a href="https://packagist.org/packages/collection/collection"><img src="https://img.shields.io/packagist/php-v/collection/collection" alt="PHP version"></a>
  <a href="https://packagist.org/packages/collection/collection"><img src="https://img.shields.io/packagist/dt/collection/collection" alt="Downloads"></a>
  <a href="LICENSE.md"><img src="https://img.shields.io/packagist/l/collection/collection" alt="License"></a>
</p>

**[Documentation](https://chipslays.github.io/collection/)** · [Quickstart](https://chipslays.github.io/collection/getting-started.html) · [Cookbook](https://chipslays.github.io/collection/cookbook.html) · [What's new in 2.1.0](https://chipslays.github.io/collection/whats-new.html)

## [All methods →](https://chipslays.github.io/collection/methods.html)

Browse the full index or jump to a letter. Select a method to see its signature, examples and results.

[Magic](https://chipslays.github.io/collection/methods.html#magic) · [A](https://chipslays.github.io/collection/methods.html#a) · [B](https://chipslays.github.io/collection/methods.html#b) · [C](https://chipslays.github.io/collection/methods.html#c) · [D](https://chipslays.github.io/collection/methods.html#d) · [E](https://chipslays.github.io/collection/methods.html#e) · [F](https://chipslays.github.io/collection/methods.html#f) · [G](https://chipslays.github.io/collection/methods.html#g) · [H](https://chipslays.github.io/collection/methods.html#h) · [I](https://chipslays.github.io/collection/methods.html#i) · [J](https://chipslays.github.io/collection/methods.html#j) · [K](https://chipslays.github.io/collection/methods.html#k) · [L](https://chipslays.github.io/collection/methods.html#l) · [M](https://chipslays.github.io/collection/methods.html#m) · [N](https://chipslays.github.io/collection/methods.html#n) · [O](https://chipslays.github.io/collection/methods.html#o) · [P](https://chipslays.github.io/collection/methods.html#p) · [R](https://chipslays.github.io/collection/methods.html#r) · [S](https://chipslays.github.io/collection/methods.html#s) · [T](https://chipslays.github.io/collection/methods.html#t) · [U](https://chipslays.github.io/collection/methods.html#u) · [V](https://chipslays.github.io/collection/methods.html#v) · [W](https://chipslays.github.io/collection/methods.html#w) · [Z](https://chipslays.github.io/collection/methods.html#z)

## Install

```bash
composer require collection/collection
```

Requires PHP 8.4+ with JSON and mbstring. No runtime Composer dependencies.

## From records to results

With Composer's autoloader loaded, use `collection()` to start a pipeline. Here we want a list of active users, sorted by name and indexed by ID.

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

[`where()`](https://chipslays.github.io/collection/methods/where.html) keeps active users, [`sortBy()`](https://chipslays.github.io/collection/methods/sortby.html) reads a nested field, and [`pluck()`](https://chipslays.github.io/collection/methods/pluck.html) builds the final lookup.

Need every name in the original order? Use a [named wildcard](https://chipslays.github.io/collection/paths.html#named-wildcards-field).

```php
$users->get('*[id].profile.name');
// [7 => 'Zoe', 2 => 'Ben', 9 => 'Ada']
```

## Find an example

| I want to… | Try this |
|---|---|
| Read an API response | [Extract nested fields](https://chipslays.github.io/collection/cookbook.html#read-a-nested-json-response) · [Rename fields for a client](https://chipslays.github.io/collection/cookbook.html#rename-fields-for-a-client) |
| Clean up input | [Keep valid zeroes](https://chipslays.github.io/collection/cookbook.html#clean-form-input-without-losing-zero) · [Fill missing settings](https://chipslays.github.io/collection/cookbook.html#merge-configuration-defaults) |
| Protect sensitive fields | [Return only public fields](https://chipslays.github.io/collection/cookbook.html#return-only-public-fields) · [Mask tokens in logs](https://chipslays.github.io/collection/cookbook.html#mask-tokens-before-logging) |
| Build a report | [Sum orders by currency](https://chipslays.github.io/collection/cookbook.html#sum-paid-orders-by-currency) · [Join orders to customers](https://chipslays.github.io/collection/cookbook.html#join-orders-to-customers) |
| Import a file | [Read a semicolon CSV](https://chipslays.github.io/collection/cookbook.html#read-a-semicolon-export) · [Find a malformed row](https://chipslays.github.io/collection/cookbook.html#locate-a-malformed-csv-record) |
| Process a large stream | [Read NDJSON](https://chipslays.github.io/collection/cookbook.html#stream-ndjson) · [Work in batches](https://chipslays.github.io/collection/cookbook.html#process-bounded-batches) |

## Choose your starting point

- **[Collection](https://chipslays.github.io/collection/getting-started.html#creating-a-collection)** for data already in memory. Learn [which operations change the original](https://chipslays.github.io/collection/getting-started.html#new-collection-or-in-place).
- **[LazyCollection](https://chipslays.github.io/collection/lazy.html)** for generators, [text files](https://chipslays.github.io/collection/methods/lines.html) and [CSV](https://chipslays.github.io/collection/methods/csv.html). See [what stays in memory](https://chipslays.github.io/collection/performance.html).
- **[Path](https://chipslays.github.io/collection/paths.html)** for reusable selectors, recursive searches and [keys containing dots](https://chipslays.github.io/collection/paths.html#keys-containing-dots).

[Compare similar methods](https://chipslays.github.io/collection/choosing.html) · [Coming from Laravel](https://chipslays.github.io/collection/laravel.html) · [Troubleshooting](https://chipslays.github.io/collection/troubleshooting.html)

## Contributing

Run `composer install` and `composer verify` to check the library, API signatures and PHP examples.
For a local documentation preview, run `npm --prefix docs ci` followed by `npm --prefix docs run dev`.
Use `npm --prefix docs run build` to check the site, links and search index.

[Report an issue](https://github.com/chipslays/collection/issues) · [MIT license](LICENSE.md)
