---
layout: home
title: Collections for PHP
hero:
  name: Collection
  text: Query, transform and stream data in PHP.
  tagline: A fluent API for arrays, objects and iterables. Access nested fields with dot notation and wildcards, or process large datasets one item at a time.
  actions:
    - theme: brand
      text: Get started
      link: /getting-started
    - theme: alt
      text: Explore methods
      link: /methods
    - theme: alt
      text: GitHub ↗
      link: https://github.com/chipslays/collection
features:
  - title: Navigate nested data
    details: Select fields across a tree, preserve IDs and distinguish a missing key from an explicit null.
    link: /paths
  - title: Stream large files
    details: Read logs, CSV and generators on demand. Take a preview or process batches.
    link: /lazy
  - title: Build your next pipeline
    details: Start from a working recipe for imports, API responses, reports or configuration.
    link: /cookbook
---

## Try a transformation

PHP 8.4+ · JSON and mbstring · No runtime Composer dependencies

```sh
composer require collection/collection
```

::: code-group

```php [Collections]
$orders = collection([
    ['paid' => true, 'total' => 42],
    ['paid' => false, 'total' => 7],
]);

return $orders->where('paid')->sum('total');
// => 42
```

```php [Nested data]
$team = collection(['users' => [
    ['id' => 7, 'profile' => ['name' => 'Ada']],
    ['id' => 9, 'profile' => ['name' => 'Zoe']],
]]);

return $team->get('users.*[id].profile.name');
// => [7 => 'Ada', 9 => 'Zoe']
```

```php [Lazy streams]
use Collection\LazyCollection;

return LazyCollection::range(1, 1_000_000)
    ->filter(fn ($n) => $n % 10 === 0)
    ->take(3)->values()->all();
// => [10, 20, 30]
```

```php [CSV]
use Collection\LazyCollection;

$file = fopen('php://temp', 'w+');
fwrite($file, "name;qty\nAda;3\nZoe;5");
rewind($file);

return LazyCollection::csv($file, delimiter: ';')
    ->cast('qty', 'strict_int')->sum('qty');
// => 8
```

:::

[How to run the examples](getting-started.md#running-examples) · [Browse the documentation](README.md) · [What's new in 2.1.0](whats-new.md)
