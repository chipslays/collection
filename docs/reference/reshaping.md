# Reshaping reference

[All methods](../methods.md) · [Guide](../reshaping.md) · [Running examples](../getting-started.md#running-examples)

## rename()

**Collection** · Returns new collection

Rename or move paths. Returns a new collection. Wildcards and recursive descent in the source are mapped onto the wildcards of the target in order. Renaming a key inside the same parent keeps its position.

```text
rename(array|string|int $from, string|int|null $to = NULL): static
```

```php
return collection(['name' => 'Ada'])->rename('name', 'profile.name')->all();
// => ['profile' => ['name' => 'Ada']]
```

### Move several keys at once

```php
return collection(['id' => 1, 'label' => 'Ada'])->rename(['id' => 'user.id', 'label' => 'user.name'])->all();
// => ['user' => ['id' => 1, 'name' => 'Ada']]
```

### Change a field on every child

```php
return collection(['rows' => [['mail' => 'a@b.test']]])->rename('rows.*.mail', 'rows.*.email')->all();
// => ['rows' => [['email' => 'a@b.test']]]
```

See also · [Collection.renameStrict()](reshaping.md#renamestrict)

## renameStrict()

**Collection** · Returns new collection

Rename paths while rejecting occupied destinations, including null values.

A missing source is skipped. A conflicting target raises `InvalidArgumentException`.

```text
renameStrict(array|string|int $from, string|int|null $to = NULL): static
```

```php
return collection(['name' => 'Ada'])->renameStrict('name', 'profile.name')->all();
// => ['profile' => ['name' => 'Ada']]
```

### Move several keys at once

```php
return collection(['id' => 1, 'label' => 'Ada'])->renameStrict(['id' => 'user.id', 'label' => 'user.name'])->all();
// => ['user' => ['id' => 1, 'name' => 'Ada']]
```

See also · [Collection.rename()](reshaping.md#rename)

## remap()

**Collection** · Returns new collection

Build a new structure for every item from [target path => source]. A source is a path (wildcards and `**` allowed), a list of literal segments, or a callback fn(`$item`, `$key`). Missing sources give null. Target paths are literal: dots create nesting, the wildcard has no meaning.

```text
remap(array $map): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->remap(['profile.label' => 'name'])->all();
// => [['profile' => ['label' => 'Zoe']], ['profile' => ['label' => 'Ada']]]
```

### Compute a field from the original row

```php
return collection([['qty' => 3, 'price' => 4]])
    ->remap(['total' => fn ($row) => $row['qty'] * $row['price']])->all();
// => [['total' => 12]]
```

### Read an absent optional field

```php
return collection([['id' => 1]])->remap(['label' => 'user.name'])->all();
// => [['label' => null]]
```

See also · [LazyCollection.remap()](streams.md#remap) · [Collection.remapStrict()](reshaping.md#remapstrict)

## remapStrict()

**Collection** · Returns new collection

Build each row from required sources. Missing fields fail. Overlapping targets such as `x` and `x.y` raise `InvalidArgumentException` before mapping.

A missing source path raises `ItemNotFoundException`. An explicit null is a value.

```text
remapStrict(array $map): static
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->remapStrict(['profile.label' => 'name'])->all();
// => [['profile' => ['label' => 'Zoe']], ['profile' => ['label' => 'Ada']]]
```

### Compute a field from the original row

```php
return collection([['qty' => 3, 'price' => 4]])
    ->remapStrict(['total' => fn ($row) => $row['qty'] * $row['price']])->all();
// => [['total' => 12]]
```

See also · [LazyCollection.remapStrict()](streams.md#remapstrict) · [Collection.remap()](reshaping.md#remap)

## cast()

**Collection** · Returns new collection

Convert matching fields in each row. Chain casters in an array to apply them in order. Missing fields are skipped. Named casters preserve nulls.

See [supported types and caster precedence](../reshaping.md#cast).

```text
cast(Path|array|string|int $casts, mixed $caster = NULL): static
```

```php
return collection([['qty' => '03']])->cast('qty', 'int')->all();
// => [['qty' => 3]]
```

### Use the original row in a callback

```php
return collection([['qty' => 2, 'pack' => 6]])
    ->cast('qty', fn ($value, $row) => $value * $row['pack'])->all();
// => [['qty' => 12, 'pack' => 6]]
```

### Convert several fields in order

```php
return collection([['qty' => ' 3 ', 'paid' => 'yes']])
    ->cast(['qty' => ['trim', 'strict_int'], 'paid' => 'strict_bool'])->all();
// => [['qty' => 3, 'paid' => true]]
```

### Convert a wildcard match inside each item

```php
return collection([['prices' => ['3', '4']]])->cast('prices.*', 'strict_int')->all();
// => [['prices' => [3, 4]]]
```

See also · [LazyCollection.cast()](streams.md#cast) · [Collection.mapInto()](mapping.md#mapinto) · [Collection.map()](mapping.md#map)

## castUsing()

**Collection** · Class setting

Register a named conversion once at startup. Extra arguments in a name like `money:USD,2` follow the value, row and key.

```text
static castUsing(string $name, Contracts\Caster|callable $caster): void
```

```php
Collection::castUsing('cents', fn ($v) => (int) round($v * 100));
return collection([['price' => '1.50']])->cast('price', 'cents')->all();
// => [['price' => 150]]
```

### Supply arguments after the caster name

```php
Collection::castUsing('scale', fn ($v, $row, $key, $factor) => $v * (int) $factor);
return collection([['qty' => 2]])->cast('qty', 'scale:5')->all();
// => [['qty' => 10]]
```

See also · [Collection.cast()](reshaping.md#cast)
