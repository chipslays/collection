# Summarize records

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Aggregate reference](reference/aggregates.md) · [Reporting recipes](cookbook.md#reporting-and-relationships)

## Choose the denominator

```php
return collection([true, true, false])->percentage(fn ($done) => $done, precision: 1) ?? 0;
// => 66.7
```

`percentage` counts every row in the denominator and returns null for empty input. Filter out ineligible rows before computing the rate. `avg` ignores nulls. `sum` on an empty set is zero. Keep a missing average distinct from a measured zero.

## Read the winning row

```php
return collection([['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']])->maxBy('id');
// => ['id' => 2, 'name' => 'Ada']
```

`max('id')` returns the largest value. `maxBy('id')` returns the associated row. Use `minBy` for the opposite extreme.

## Describe a distribution

```php
return collection([2, 4, 4, 6])->standardDeviation();
// => 1.4142135623730951
```

`standardDeviation` uses population variance by default. Pass `sample: true` for a sample. Fewer than two non-null observations give null. `median` gives the center after sorting. `mode` returns all values tied for highest frequency.

```php
return collection([2, 4, 4, 6])->mode();
// => [4]
```


## Quick reference

- <a id="sum" name="sum"></a>[sum()](reference/aggregates.md#sum)
- <a id="product" name="product"></a>[product()](reference/aggregates.md#product)
- <a id="avg--average" name="avg--average"></a>[avg()](reference/aggregates.md#avg) · [average()](reference/aggregates.md#average)
- <a id="min--max" name="min--max"></a>[min()](reference/aggregates.md#min) · [max()](reference/aggregates.md#max)
- <a id="minby--maxby" name="minby--maxby"></a>[minBy()](reference/aggregates.md#minby) · [maxBy()](reference/aggregates.md#maxby)
- <a id="median" name="median"></a>[median()](reference/aggregates.md#median)
- <a id="mode" name="mode"></a>[mode()](reference/aggregates.md#mode)
- <a id="standarddeviation" name="standarddeviation"></a>[standardDeviation()](reference/aggregates.md#standarddeviation)
- <a id="percentage" name="percentage"></a>[percentage()](reference/aggregates.md#percentage)
