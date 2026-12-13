# Path reference

[All methods](../methods.md) · [Guide](../paths.md) · [Running examples](../getting-started.md#running-examples)

## of()

**Path**

Build a path from exact keys. Use an empty path for the root. Dots and stars inside keys are ordinary characters.

```text
static of(string|int ...$segments): self
```

```php
return collection(['a.b' => 1])->get(Path::of('a.b'));
// => 1
```

### Address a key literally named with a star

```php
return collection(['*' => 4, 'x' => 2])->get(Path::of('*'));
// => 4
```

See also · [Path.parse()](selectors.md#parse)

## parse()

**Path** · Since 2.1.0

Compile a selector string once. Supply the syntax of the input here, even when the receiving collection uses different defaults.

```text
static parse(string $path, string $wildcard = '*', string $delimiter = '.'): self
```

```php
return collection(['a' => ['b' => 1]])->get(Path::parse('a/b', delimiter: '/'));
// => 1
```

### Compile custom wildcard syntax

```php
$path = Path::parse('rows/#/id', wildcard: '#', delimiter: '/');
return collection(['rows' => [['id' => 7]]])->get($path);
// => [7]
```

See also · [Path.of()](selectors.md#of)

## key()

**Path** · Since 2.1.0

Append one literal key to a new path. This is safe for user-supplied field names containing dots or stars.

```text
key(string|int $key): self
```

```php
return Path::of('user')->key('profile.name')->segments();
// => ['user', 'profile.name']
```

### Append a literal wildcard character

```php
return collection(['x' => ['*' => 7]])->get(Path::of('x')->key('*'));
// => 7
```

See also · [Path.append()](selectors.md#append)

## append()

**Path** · Since 2.1.0

Combine a reusable prefix and a suffix without modifying either path.

```text
append(self $path): self
```

```php
return Path::of('user')->append(Path::of('name'))->segments();
// => ['user', 'name']
```

### Reuse a selector suffix

```php
$ids = Path::parse('*.id');
return collection(['rows' => [['id' => 3]]])->get(Path::of('rows')->append($ids));
// => [3]
```

See also · [Path.key()](selectors.md#key)

## wildcard()

**Path** · Since 2.1.0

Visit each child. Pass a field to index matches by that field instead of the original parent key.

```text
wildcard(self|string|int|null $keyBy = NULL): self
```

```php
return collection([
    ['id' => 1, 'name' => 'Zoe'],
    ['id' => 2, 'name' => 'Ada'],
])->get(Path::of()->wildcard('id')->key('name'));
// => [1 => 'Zoe', 2 => 'Ada']
```

### Keep each parent key

```php
return collection([5 => ['id' => 1]])->get(Path::of()->wildcard()->key('id'));
// => [5 => 1]
```

See also · [Path.recursive()](selectors.md#recursive)

## recursive()

**Path** · Since 2.1.0

Search descendants at arbitrary depth. Append the field to look for after this step.

```text
recursive(): self
```

```php
return collection(['a' => ['id' => 7]])->get(Path::of()->recursive()->key('id'));
// => ['a.id' => 7]
```

### Limit descent to a subtree

```php
return collection(['id' => 1, 'data' => ['id' => 2]])->get(Path::of('data')->recursive()->key('id'));
// => ['data.id' => 2]
```

See also · [Path.wildcard()](selectors.md#wildcard)

## isLiteral()

**Path** · Since 2.1.0

Check whether the path contains only exact segments. A literal star still counts as a key.

```text
isLiteral(): bool
```

```php
return Path::of('*')->isLiteral();
// => true
```

### Identify a selector

```php
return Path::parse('users.*.name')->isLiteral();
// => false
```

See also · [Path.segments()](selectors.md#segments)

## segments()

**Path**

Inspect the ordered path segments. Keep the Path object itself when you need to preserve selector semantics.

```text
segments(): array
```

```php
return Path::of('a.b', 'c')->segments();
// => ['a.b', 'c']
```

### Read the root segments

```php
return Path::of()->segments();
// => []
```

See also · [Path.isLiteral()](selectors.md#isliteral)
