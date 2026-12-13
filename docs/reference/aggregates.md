# Aggregates reference

[All methods](../methods.md) · [Guide](../aggregates.md) · [Running examples](../getting-started.md#running-examples)

## sum()

**Collection**

Sum of the values. With a path or callback, sum of the values it returns.

Empty input sums to zero. Use `avg()` for the mean of non-null values.

```text
sum(mixed $callback = NULL): int|float
```

```php
return collection([2, 4, 4, 6])->sum();
// => 16
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->sum('p.x');
// => 8
```

### Handle no observations

```php
return collection([])->sum();
// => 0
```

See also · [LazyCollection.sum()](streams.md#sum) · [Collection.product()](aggregates.md#product) · [Collection.avg()](aggregates.md#avg)

## product()

**Collection**

Product of the values. With a path or callback, product of the values it returns.

```text
product(mixed $callback = NULL): int|float
```

```php
return collection([2, 4, 4, 6])->product();
// => 192
```

### Multiply selected quantities

```php
return collection([['n' => 3], ['n' => 4]])->product('n');
// => 12
```

See also · [Collection.sum()](aggregates.md#sum) · [Collection.avg()](aggregates.md#avg)

## avg()

**Collection**

Average of non-null values, or null when there are none.

```text
avg(mixed $callback = NULL): int|float|null
```

```php
return collection([2, 4, 4, 6])->avg();
// => 4
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->avg('p.x');
// => 4
```

### Handle no observations

```php
return collection([])->avg();
// => null
```

See also · [LazyCollection.avg()](streams.md#avg) · [Collection.sum()](aggregates.md#sum) · [Collection.product()](aggregates.md#product)

## average()

**Collection**

Alias for avg().

```text
average(mixed $callback = NULL): int|float|null
```

```php
return collection([2, 4, 4, 6])->average();
// => 4
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->average('p.x');
// => 4
```

### Handle no observations

```php
return collection([])->average();
// => null
```

See also · [Collection.avg()](aggregates.md#avg) · [Collection.median()](aggregates.md#median)

## min()

**Collection**

Smallest non-null value, or null when there are none.

```text
min(mixed $callback = NULL): mixed
```

```php
return collection([2, 4, 4, 6])->min();
// => 2
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->min('p.x');
// => 3
```

### Handle no observations

```php
return collection([])->min();
// => null
```

See also · [LazyCollection.min()](streams.md#min) · [Collection.minBy()](aggregates.md#minby) · [Collection.max()](aggregates.md#max) · [Collection.maxBy()](aggregates.md#maxby)

## max()

**Collection**

Largest non-null value, or null when there are none.

```text
max(mixed $callback = NULL): mixed
```

```php
return collection([2, 4, 4, 6])->max();
// => 6
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->max('p.x');
// => 5
```

### Handle no observations

```php
return collection([])->max();
// => null
```

See also · [LazyCollection.max()](streams.md#max) · [Collection.min()](aggregates.md#min) · [Collection.minBy()](aggregates.md#minby) · [Collection.maxBy()](aggregates.md#maxby)

## minBy()

**Collection**

The whole item holding the smallest value (first one on ties).

```text
minBy(mixed $callback): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->minBy('id');
// => ['id' => 1, 'name' => 'Zoe']
```

### Rank rows using a callback

```php
return collection(['a', 'abc'])->minBy(fn ($s) => strlen($s));
// => 'a'
```

See also · [Collection.min()](aggregates.md#min) · [Collection.max()](aggregates.md#max) · [Collection.maxBy()](aggregates.md#maxby)

## maxBy()

**Collection**

The whole item holding the largest value (first one on ties).

```text
maxBy(mixed $callback): mixed
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->maxBy('id');
// => ['id' => 2, 'name' => 'Ada']
```

### Rank rows using a callback

```php
return collection(['a', 'abc'])->maxBy(fn ($s) => strlen($s));
// => 'abc'
```

See also · [Collection.min()](aggregates.md#min) · [Collection.minBy()](aggregates.md#minby) · [Collection.max()](aggregates.md#max)

## median()

**Collection**

Median of non-null values. The mean of the two middle values for an even count.

```text
median(mixed $key = NULL, int $flags = 0): int|float|null
```

```php
return collection([2, 4, 4, 6])->median();
// => 4
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->median('p.x');
// => 4
```

### Handle no observations

```php
return collection([])->median();
// => null
```

See also · [Collection.avg()](aggregates.md#avg) · [Collection.average()](aggregates.md#average)

## mode()

**Collection**

Most frequent values, or null if there are no non-null values. Scalar ties sort ascending. Other ties keep their original order.

```text
mode(mixed $key = NULL): ?array
```

```php
return collection([2, 4, 4, 6])->mode();
// => [4]
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->mode('p.x');
// => [3, 5]
```

### Handle no observations

```php
return collection([])->mode();
// => null
```

See also · [Collection.countBy()](grouping.md#countby)

## standardDeviation()

**Collection**

Standard deviation of non-null values. Null when fewer than two. Population deviation by default. `$sample` = true divides by n - 1.

```text
standardDeviation(mixed $key = NULL, bool $sample = false): ?float
```

```php
return collection([2, 4, 4, 6])->standardDeviation();
// => 1.4142135623730951
```

### Aggregate a nested numeric field and skip absent values

```php
return collection([['p' => ['x' => 3]], [], ['p' => ['x' => 5]]])->standardDeviation('p.x');
// => 1.0
```

### Handle no observations

```php
return collection([])->standardDeviation();
// => null
```

### Calculate sample deviation

```php
return collection([1, 2, 3])->standardDeviation(sample: true);
// => 1.0
```

See also · [Collection.avg()](aggregates.md#avg)

## percentage()

**Collection**

Percentage (0-100) of items passing the test. Null for an empty collection. The test accepts where()-style arguments: a callable or a path (truthy check).

```text
percentage(mixed $callback, int $precision = 2, RoundingMode|int $mode = 1): ?float
```

```php
return collection([1, 2, 3])->percentage(fn ($n) => $n > 1);
// => 66.67
```

### Test a field directly

```php
return collection([['ok' => true], ['ok' => false]])->percentage('ok');
// => 50.0
```

See also · [Collection.countBy()](grouping.md#countby)
