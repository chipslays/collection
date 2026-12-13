# Sort, group and index

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Sorting](reference/sorting.md) · [Grouping](reference/grouping.md)

## Sorting

```php
$rows = collection([['name' => 'Zoe', 'score' => 4], ['name' => 'Ada', 'score' => 4]]);
return $rows->sortBy(['score' => 'desc', 'name'])->pluck('name')->all();
// => ['Ada', 'Zoe']
```

Sorting retains original keys. Reindex before sending a JSON list. For a single criterion, a callback extracts the value. In a multi-criterion list a comparison callback receives two rows and returns a negative number, zero or a positive number.

```php
return collection(['b' => 1, 'A' => 2])->sortKeysUsing('strcasecmp')->all();
// => ['A' => 2, 'b' => 1]
```

## Grouping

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

`groupBy` can take several levels. A row whose group value is an array can enter several groups. Pass `preserveKeys: true` to retain source keys inside each group. `countBy` avoids storing the groups when counts are enough.

## Prevent index collisions

```php
try {
    collection([['id' => 1], ['id' => '1']])->keyByOrFail('id');
} catch (InvalidArgumentException $error) {
    return 'duplicate';
}
// => 'duplicate'
```

`keyBy` deliberately keeps the last row for each key. PHP treats the string `'1'` and integer `1` as the same array key. Use `keyByOrFail` when a duplicate signals invalid input.

## Build a matrix

```php
$rows = collection([
    ['city' => 'Oslo', 'sku' => 'A', 'qty' => 2],
    ['city' => 'Oslo', 'sku' => 'A', 'qty' => 3],
]);
return $rows->pivot('city', 'sku', 'qty')->all();
// => ['Oslo' => ['A' => 5]]
```


## Quick reference

- <a id="sort" name="sort"></a>[sort()](reference/sorting.md#sort)
- <a id="sortdesc" name="sortdesc"></a>[sortDesc()](reference/sorting.md#sortdesc)
- <a id="sortby" name="sortby"></a>[sortBy()](reference/sorting.md#sortby)
- <a id="sortbydesc" name="sortbydesc"></a>[sortByDesc()](reference/sorting.md#sortbydesc)
- <a id="sortkeys--sortkeysdesc" name="sortkeys--sortkeysdesc"></a>[sortKeys()](reference/sorting.md#sortkeys) · [sortKeysDesc()](reference/sorting.md#sortkeysdesc)
- <a id="sortkeysusing--ksort" name="sortkeysusing--ksort"></a>[sortKeysUsing()](reference/sorting.md#sortkeysusing) · [ksort()](reference/sorting.md#ksort)
- <a id="groupby" name="groupby"></a>[groupBy()](reference/grouping.md#groupby)
- <a id="keyby--mapby" name="keyby--mapby"></a>[keyBy()](reference/grouping.md#keyby) · [mapBy()](reference/grouping.md#mapby)
- <a id="keybyorfail" name="keybyorfail"></a>[keyByOrFail()](reference/grouping.md#keybyorfail)
- <a id="pivot" name="pivot"></a>[pivot()](reference/grouping.md#pivot)
- <a id="countby" name="countby"></a>[countBy()](reference/grouping.md#countby)
- <a id="partition" name="partition"></a>[partition()](reference/filtering.md#partition)
