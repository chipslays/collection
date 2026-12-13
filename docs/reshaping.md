# Reshaping: rename, remap & cast

[👈 Documentation](README.md)

Three tools for turning data you received into data you want. All return a **new** collection, support wildcards and recursive descent in [paths](paths.md), and clone objects along write paths.

- [rename](#rename) - rename or move keys
- [remap](#remap) - build a new structure for every item
- [remapStrict](#remapstrict) - require source paths when building a new structure
- [cast](#cast) - convert values to the right types

---

## rename()

```php
rename(string|int|array $from, string|int|null $to = null): static
renameStrict(string|int|array $from, string|int|null $to = null): static
```

Renames or moves paths in the collection.

```php
$c->rename('user.mail', 'user.email');                 // rename, position kept
$c->rename('user.age', 'meta.age');                    // move to another branch
$c->rename(['id' => 'uuid', 'mail' => 'email']);       // several at once
```

Wildcards and `**` in the source map onto the wildcards of the target in order.

```php
$c->rename('users.*.mail', 'users.*.email');           // in every user
$c->rename('users.*.mail', 'emails.*');                // collect into a new list
$c->rename('**.e_mail', '**.email');                   // at any depth
```

When both a parent and one of its descendants match, the descendant follows the parent to its new path. For example, `rename('**.x', '**.y')` turns `['x' => ['x' => 1]]` into `['y' => ['y' => 1]]`.

`rename()` replaces an occupied destination. Use `renameStrict()` to throw `InvalidArgumentException` if a destination already exists, including a key set to `null`. Both methods skip missing sources and reject conflicting moves or mismatched wildcards.

---

## remap()

```php
remap(array $map): static
```

Builds a new structure for **every item** from `[target path => source]`. Use it to turn an API response into your own format in one place.

```php
$users = collection($apiResponse['data'])->remap([
    'id'           => 'user_id',
    'name'         => 'profile.full_name',
    'address.city' => 'addresses.0.city',        // dots in the target create nesting
    'tags'         => 'roles.*.slug',            // wildcard -> array
    'label'        => fn($u, $key) => "#{$u['user_id']} {$u['profile']['full_name']}",
]);
```

- A **source** is a string path, a `Path` object, a list of literal segments (`['meta', 'a.b']`), or a callback `fn($item, $key)`. A missing source gives `null`.
- A **target** is taken literally: the delimiter creates nesting, the wildcard has no special meaning.
- Item keys are preserved; fields come out in the order of the map.

To keep the item and only rename some keys, use [`rename()`](#rename); to keep some fields as they are, use [`select()`](transforming.md#select).

---

## remapStrict()

```php
remapStrict(array $map): static
```

Uses the same mapping as `remap()` and throws `Collection\Exceptions\ItemNotFoundException` on the first missing source. The error includes the source path, the original item key and the target. An explicit `null` value is valid, including a callback result. Wildcard sources require at least one match and keep the usual wildcard result shape.

`remapStrict()` rejects duplicate or overlapping target paths with `InvalidArgumentException` before processing any rows. For example, `x` and `x.y` conflict in either order. Sibling targets `x.y` and `x.z` work together. Use `x\.y` for a literal key containing a dot. Ordinary `remap()` still writes targets in order.

```php
$rows = Collection::make(['u7' => ['profile' => ['name' => 'Alice']]]);

$rows->remapStrict(['phone' => 'profile.phone']);
// Missing remap source [profile.phone] for item [u7] (target [phone]).
```

---

## cast()

```php
cast(string|int|array|Path $casts, mixed $caster = null): static
```

Converts values at paths inside **every item**:

```php
$orders->cast([
    'id'             => 'int',
    'total'          => 'float:2',
    'paid'           => 'bool',
    'status'         => OrderStatus::class,
    'created_at'     => 'datetime',
    'items.*.qty'    => 'int',
    'customer.email' => ['trim', 'strtolower'],
]);

$orders->cast('created_at', 'datetime:d.m.Y');   // single path
```

Missing paths are left untouched. Named casters keep `null` as `null`; callables and `Caster` objects receive it and decide themselves.

### Built-in casters

`strict_int` and `strict_bool` throw `InvalidArgumentException` for invalid non-null inputs, including whitespace-padded strings. To accept padding explicitly, use a chain such as `['trim', 'strict_int']`.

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

Formats without `!` or `|` get `!` prepended, so `datetime:Y-m-d` gives midnight, not "now". A value that does not match the format throws `InvalidArgumentException`.

### Classes and enums

```php
$rows->cast([
    'status'  => Status::class,           // backed enum: Status::from($value)
    'status2' => Status::class . ':try',  // Status::tryFrom($value), null when invalid
    'size'    => Size::class,             // pure enum: case by name, Size::M
    'at'      => DateTime::class,         // any DateTimeInterface class (Carbon too)
    'price'   => Money::class,            // any other class: new Money($value)
]);
```

A value that is already an instance of the class is kept as is.

### Callbacks

Any callable receives `($value, $item, $key)` - the value, the whole item (before casting) and the item key:

```php
$orders->cast([
    'total' => fn($value, $order) => new Money($value, $order['currency']),
    'slug'  => fn($value, $item, $key) => $value ?? "order-{$key}",
    'name'  => trim(...),                 // built-ins receive only the value
    'title' => 'ucfirst',                 // any global function by name
]);
```

### Caster objects

For reusable, configurable casters implement `Collection\Contracts\Caster`:

```php
use Collection\Contracts\Caster;

final class MoneyCast implements Caster
{
    public function __construct(private string $currency = 'EUR') {}

    public function cast(mixed $value, mixed $item, string|int $key): mixed
    {
        return new Money((int) round($value * 100), $this->currency);
    }
}

$orders->cast(['total' => new MoneyCast('USD')]);
```

### Named casters

Register a caster once and use it by name everywhere. Arguments after `:` are split by `,` and passed after `$key`:

```php
Collection::castUsing('money', fn($value, $item, $key, $currency = 'EUR') => new Money($value, $currency));
Collection::castUsing('usd', new MoneyCast('USD'));

$orders->cast(['total' => 'money:USD', 'tax' => 'money', 'fee' => 'usd']);
```

### Chains

A list of casters is applied left to right:

```php
$users->cast(['email' => ['trim', 'strtolower'], 'age' => ['trim', 'int']]);
```

### Where casters come from

For a string caster the lookup order is: a name registered with `castUsing()` → a built-in caster (lowercase names) → a class or enum → a global function. Anything else throws `InvalidArgumentException`.
