# Contracts reference

[All methods](../methods.md) · [Guide](../advanced.md) · [Running examples](../getting-started.md#running-examples)

## collection()

**Global**

Create a Collection with the global helper. Passing an existing Collection creates another instance. Nested objects can still be shared.

```text
collection(mixed $items = [], string $wildcard = '*', string $delimiter = '.'): Collection
```

```php
return collection(['a' => 1])->get('a');
// => 1
```

### Check whether an existing collection is reused

```php
$rows = collection([1]);
return collection($rows) === $rows;
// => false
```

See also · [Arrayable.toArray()](contracts.md#toarray)

## toArray()

**Arrayable**

Expose an array representation for collection input. Implement this on a value object when its public data differs from its stored properties.

```text
toArray(): array
```

```php
$row = new class implements \Collection\Contracts\Arrayable {
    public function toArray(): array { return ['id' => 7]; }
};
return collection($row)->all();
// => ['id' => 7]
```

See also · [Caster.cast()](contracts.md#cast)

## cast()

**Caster**

Encapsulate a reusable conversion. The arguments are the field value, original row and row key. A missing path skips the caster.

```text
cast(mixed $value, mixed $item, string|int $key): mixed
```

```php
$cents = new class implements \Collection\Contracts\Caster {
    public function cast(mixed $value, mixed $item, string|int $key): mixed
    {
        return (int) round($value * 100);
    }
};
return collection([['price' => '1.50']])->cast('price', $cents)->all();
// => [['price' => 150]]
```

See also · [Helpers.collection()](contracts.md#collection)
