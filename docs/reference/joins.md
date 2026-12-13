# Joins reference

[All methods](../methods.md) · [Guide](../combining.md) · [Running examples](../getting-started.md#running-examples)

## joinBy()

**Collection** · Returns new collection

Inner join by paths or callbacks, returning a pair for every matching row.

If both sides contain multiple rows with the same key, every matching combination appears.

```text
joinBy(iterable $items, mixed $leftKey, mixed $rightKey = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->joinBy([['owner' => 1, 'sku' => 'A']], 'id', 'owner')->all();
// => [['left' => ['id' => 1, 'name' => 'Zoe'], 'right' => ['owner' => 1, 'sku' => 'A']]]
```

### Match repeated IDs using the same key on both sides

```php
return collection([['id' => 2]])->joinBy([['id' => 2], ['id' => 2]], 'id')->all();
// => [['left' => ['id' => 2], 'right' => ['id' => 2]], ['left' => ['id' => 2], 'right' => ['id' => 2]]]
```

See also · [Collection.leftJoinBy()](joins.md#leftjoinby) · [Collection.semiJoinBy()](joins.md#semijoinby) · [Collection.antiJoinBy()](joins.md#antijoinby)

## leftJoinBy()

**Collection** · Returns new collection · Since 2.1.0

Keep every left row. Each match produces a pair. A left row with no match gets a null right side.

```text
leftJoinBy(iterable $items, mixed $leftKey, mixed $rightKey = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->leftJoinBy([['owner' => 1, 'sku' => 'A']], 'id', 'owner')->all();
// => [['left' => ['id' => 1, 'name' => 'Zoe'], 'right' => ['owner' => 1, 'sku' => 'A']], ['left' => ['id' => 2, 'name' => 'Ada'], 'right' => null]]
```

### Match repeated IDs using the same key on both sides

```php
return collection([['id' => 2]])->leftJoinBy([['id' => 2], ['id' => 2]], 'id')->all();
// => [['left' => ['id' => 2], 'right' => ['id' => 2]], ['left' => ['id' => 2], 'right' => ['id' => 2]]]
```

See also · [Collection.joinBy()](joins.md#joinby) · [Collection.semiJoinBy()](joins.md#semijoinby) · [Collection.antiJoinBy()](joins.md#antijoinby)

## semiJoinBy()

**Collection** · Returns new collection · Since 2.1.0

Keep each left row that has at least one match. Matching right rows do not multiply the output.

```text
semiJoinBy(iterable $items, mixed $leftKey, mixed $rightKey = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->semiJoinBy([['owner' => 1, 'sku' => 'A']], 'id', 'owner')->all();
// => [['id' => 1, 'name' => 'Zoe']]
```

### Match repeated IDs using the same key on both sides

```php
return collection([['id' => 2]])->semiJoinBy([['id' => 2], ['id' => 2]], 'id')->all();
// => [['id' => 2]]
```

See also · [Collection.joinBy()](joins.md#joinby) · [Collection.leftJoinBy()](joins.md#leftjoinby) · [Collection.antiJoinBy()](joins.md#antijoinby)

## antiJoinBy()

**Collection** · Returns new collection · Since 2.1.0

Find left rows without a matching right row. Useful for finding orphaned references.

```text
antiJoinBy(iterable $items, mixed $leftKey, mixed $rightKey = NULL): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->antiJoinBy([['owner' => 1, 'sku' => 'A']], 'id', 'owner')->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

### Match repeated IDs using the same key on both sides

```php
return collection([['id' => 2]])->antiJoinBy([['id' => 2], ['id' => 2]], 'id')->all();
// => []
```

See also · [Collection.joinBy()](joins.md#joinby) · [Collection.leftJoinBy()](joins.md#leftjoinby) · [Collection.semiJoinBy()](joins.md#semijoinby)
