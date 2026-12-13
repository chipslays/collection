# Strings reference

[All methods](../methods.md) · [Guide](../reading-writing.md) · [Running examples](../getting-started.md#running-examples)

## join()

**Collection**

Join values. `$finalGlue` (when not empty) joins the last two.

```text
join(string $glue = '', ?string $finalGlue = ''): string
```

```php
return collection(['a', 'b', 'c'])->join(', ', ' and ');
// => 'a, b and c'
```

### Use the same separator throughout

```php
return collection(['a', 'b', 'c'])->join('/');
// => 'a/b/c'
```

See also · [Collection.implode()](strings.md#implode)

## implode()

**Collection**

Join values. For arrays/objects the first argument is a path (or callback).

```text
implode(mixed $value = '', ?string $glue = NULL): string
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->implode('name', ', ');
// => 'Zoe, Ada'
```

### Join a scalar list

```php
return collection([1, 2, 3])->implode('-');
// => '1-2-3'
```

See also · [Collection.join()](strings.md#join)

## toArray()

**Collection**

Items as a plain array. Nested collections/Arrayable values are converted too.

```text
toArray(): array
```

```php
return collection(['tags' => collection(['php'])])->toArray();
// => ['tags' => ['php']]
```

See also · [LazyCollection.toArray()](streams.md#toarray) · [Collection.all()](reading.md#all) · [Collection.jsonSerialize()](strings.md#jsonserialize)

## jsonSerialize()

**Collection**

Get the data to serialize with json_encode().

```text
jsonSerialize(): array
```

```php
return collection([1, 2])->jsonSerialize();
// => [1, 2]
```

See also · [LazyCollection.jsonSerialize()](streams.md#jsonserialize) · [Collection.toArray()](strings.md#toarray) · [Collection.all()](reading.md#all)

## toJson()

**Collection**

JSON string. `$flags`/`$depth` go to json_encode(). JSON_THROW_ON_ERROR is always on.

```text
toJson(int $flags = 0, int $depth = 512): string
```

```php
return collection([2 => 'Ada'])->toJson();
// => '{"2":"Ada"}'
```

### Keep Unicode readable

```php
return collection(['café'])->toJson(flags: JSON_UNESCAPED_UNICODE);
// => '["café"]'
```

See also · [LazyCollection.toJson()](streams.md#tojson) · [Collection.toPrettyJson()](strings.md#toprettyjson) · [Collection.__toString()](strings.md#__tostring) · [Collection.escapeWhenCastingToString()](strings.md#escapewhencastingtostring)

## toPrettyJson()

**Collection**

Pretty-printed JSON string.

```text
toPrettyJson(int $flags = 0, int $depth = 512): string
```

```php
return collection(['id' => 1])->toPrettyJson();
// => '{\n    "id": 1\n}'
```

### Keep Unicode readable

```php
return collection(['café'])->toPrettyJson(flags: JSON_UNESCAPED_UNICODE);
// => '[\n    "café"\n]'
```

See also · [Collection.toJson()](strings.md#tojson) · [Collection.__toString()](strings.md#__tostring) · [Collection.escapeWhenCastingToString()](strings.md#escapewhencastingtostring)

## escapeWhenCastingToString()

**Collection** · Mutates

HTML-escape the JSON produced by string casting.

```text
escapeWhenCastingToString(bool $escape = true): static
```

```php
return (string) collection(['<b>'])->escapeWhenCastingToString();
// => '[&quot;&lt;b&gt;&quot;]'
```

### Disable HTML escaping explicitly

```php
return (string) collection(['<b>'])->escapeWhenCastingToString(false);
// => '["<b>"]'
```

See also · [Collection.toJson()](strings.md#tojson) · [Collection.toPrettyJson()](strings.md#toprettyjson) · [Collection.__toString()](strings.md#__tostring)

## __toString()

**Collection**

JSON string of the items, HTML-escaped when escapeWhenCastingToString() is on.

```text
__toString(): string
```

```php
return (string) collection(['id' => 7]);
// => '{"id":7}'
```

### Disable HTML escaping explicitly

```php
return (string) collection(['<b>'])->escapeWhenCastingToString(false);
// => '["<b>"]'
```

See also · [Collection.toJson()](strings.md#tojson) · [Collection.toPrettyJson()](strings.md#toprettyjson) · [Collection.escapeWhenCastingToString()](strings.md#escapewhencastingtostring)
