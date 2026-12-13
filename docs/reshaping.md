# Rename, remap and cast

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Reshaping reference](reference/reshaping.md) · [Custom converters](advanced.md#custom-casters)

## rename()

```php
return collection(['name' => 'Ada'])->rename('name', 'profile.name')->all();
// => ['profile' => ['name' => 'Ada']]
```

Use `rename` on the whole document. Map old paths to new ones. Wildcards on the source correspond to targets in order, as in `rename('users.*.mail', 'users.*.email')`. When both parent and child match a recursive move, the child follows its parent. Missing sources are skipped. Conflicting moves and mismatched wildcards fail.

`rename` replaces an occupied destination. `renameStrict` rejects one even when it contains null.

## remap()

```php
return collection([['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']])->remap(['profile.label' => 'name'])->all();
// => [['profile' => ['label' => 'Zoe']], ['profile' => ['label' => 'Ada']]]
```

Use `remap` per item. The map runs in the opposite direction from `rename`. Target fields point to source paths, literal segment lists or callbacks receiving the row and its key. A missing source becomes null. Dots create nesting in targets. A star in a target is literal.

## remapStrict()

```php
$rows = collection([['id' => 9, 'display_name' => 'Ada']]);
return $rows->remapStrict(['user.id' => 'id', 'user.label' => 'display_name'])->all();
// => [['user' => ['id' => 9, 'label' => 'Ada']]]
```

Missing source paths throw `ItemNotFoundException`. Present nulls are valid. Overlapping targets such as `profile` and `profile.name` throw `InvalidArgumentException` before mapping. Use distinct targets to avoid order-dependent overwrites.

<a id="chains" name="chains"></a>

<a id="where-casters-come-from" name="where-casters-come-from"></a>

## cast()

```php
$rows = collection([['email' => ' ADA@EXAMPLE.ORG ', 'id' => 7]]);
return $rows->cast(['email' => ['trim', 'strtolower']])->all();
// => [['email' => 'ada@example.org', 'id' => 7]]
```

String casters resolve in this order — registered names, built-ins, classes or enums, then global functions. Unknown names throw `InvalidArgumentException`. A chain runs left to right. Missing paths are left untouched. Named casters preserve nulls while callback and Caster implementations can replace them.

### Built-in casters

| Caster | Result |
|---|---|
| `strict_int` | integer or in-range decimal string with optional sign and leading zeros |
| `strict_bool` | boolean, integer 0 or 1, or one of the case-insensitive strings `0`, `1`, `true`, `false`, `on`, `off`, `yes`, `no` |
| `int`, `integer` | `(int)`; a `DateTimeInterface` becomes its timestamp |
| `float`, `double`, `real` | `(float)`; `float:2` rounds to 2 decimals |
| `decimal:2` | fixed-point **string**, `'12.50'` |
| `string` | `(string)`; arrays and plain objects become JSON, enums their value, dates `ATOM` (or `string:Y-m-d`) |
| `bool`, `boolean` | strings via `FILTER_VALIDATE_BOOL`: `'false'`, `'no'`, `'off'`, `'0'` → `false` |
| `array` | JSON array/object strings are decoded; collections and iterables converted |
| `json` | decodes a JSON string (throws on invalid JSON) |
| `object` | JSON string or array → `stdClass` |
| `collection` | a `Collection` (JSON strings decoded) |
| `datetime`, `immutable_datetime` | `DateTimeImmutable`; numbers are timestamps; `datetime:d.m.Y` parses with a format |
| `date` | like `datetime`, time set to midnight |
| `timestamp` | Unix timestamp (`int`) |

### Strict conversion

```php
return collection([['qty' => '03']])->cast('qty', 'int')->all();
// => [['qty' => 3]]
```

Use `strict_int` and `strict_bool` to reject ambiguous input with `InvalidArgumentException`. A string of digits may be a postal code or SKU. Keep it as a string when leading zeroes matter.

<a id="classes-and-enums" name="classes-and-enums"></a>

### Enums and classes

Backed enums use `from`. Append `:try` for `tryFrom`. Pure enum cases resolve by name. Other value classes receive the field in their constructor. An existing instance passes through. Prefer a callback when another field such as currency affects construction.

### Callbacks

A callback receives the original value, the complete unconverted item and the source key. Built-ins like `trim` can be passed directly. Keep conversions deterministic if the input may be replayed.

<a id="caster-objects" name="caster-objects"></a>

### Named casters

```php
Collection::castUsing('cents', fn ($v) => (int) round($v * 100));
return collection([['price' => '1.50']])->cast('price', 'cents')->all();
// => [['price' => 150]]
```

Additional arguments in `money:USD,2` arrive after the row key as strings. For stateful configuration see the [Caster contract](reference/contracts.md#cast).
