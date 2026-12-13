# Use Collection in an application

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Standalone setup](getting-started.md) · [Laravel](laravel.md) · [File readers](lazy.md)

## PHP services

Keep the input boundary as `iterable` if callers may provide arrays or cursors. Give the return value a concrete shape so consumers know whether keys have meaning.

```php
$labels = static fn (iterable $rows): array => collection($rows)->pluck('name', 'id')->all();

return $labels([['id' => 7, 'name' => 'Ada']]);
// => [7 => 'Ada']
```

## CLI imports

```php
$file = fopen('php://temp', 'w+');
fwrite($file, "{\"id\":1}\n\n{\"id\":2}\n");
rewind($file);
return LazyCollection::lines($file, skipEmpty: true)
    ->map(fn ($line) => json_decode($line, true, flags: JSON_THROW_ON_ERROR))
    ->firstWhere('id', 2);
// => ['id' => 2]
```

For a CLI command, replace the temporary stream with `STDIN`. The reader borrows this handle. Process rows with `each` or `chunk`. Catch parsing exceptions around consumption and write diagnostics to STDERR to keep stdout machine-readable.

## PDO cursors

This adapter expects an application-provided PDO connection and an orders table. Open a new statement on each pass. Driver buffering is independent of collection buffering.

```php ignore
$orders = LazyCollection::make(function () use ($pdo) {
    $query = $pdo->query('SELECT id, total FROM orders ORDER BY id');
    try {
        while ($row = $query->fetch(PDO::FETCH_ASSOC)) {
            yield $row;
        }
    } finally {
        $query->closeCursor();
    }
});

$total = $orders->sum('total');
```

For repeatable reports use a consistent database snapshot. Reopening the cursor can observe new records.
