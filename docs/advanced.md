# Extend Collection

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Contracts](reference/contracts.md) · [Extension methods](reference/extensions.md) · [Pipelines](pipelines.md)

## Arrayable input

```php
$row = new class implements \Collection\Contracts\Arrayable {
    public function toArray(): array { return ['id' => 7]; }
};
return collection($row)->all();
// => ['id' => 7]
```

Implement `Collection\Contracts\Arrayable` to control how a domain object enters a collection. Include only fields intended for consumers.

## Custom casters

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

Use a Caster object for explicit configuration. For a shared shorthand use [castUsing](reference/reshaping.md#castusing) once during application startup. Both receive the field, original item and item key.

## Macros

```php
Collection::mixin(new class {
    public function total() { return fn () => $this->sum(); }
});
return collection([2, 3])->total();
// => 5
```

A mixin method supplies a callable. The macro closure can access the receiving collection through `$this`. Check `hasMacro` and `method_exists` before choosing names. Built-in methods take precedence. In long-lived workers register once and avoid capturing request data. `flushMacros` removes all registered macros, so reserve it for isolated tests.

## Subclasses

```php
class Users extends Collection
{
    public function active(): static
    {
        return $this->where('active', true);
    }
}

return Users::make([['active' => true], ['active' => false]])->active()->count();
// => 1
```

Derived operations construct `new static($items, $wildcard, $delimiter)`. Preserve that constructor contract and accept every parent argument type in overridden methods. For example, [cast](reference/reshaping.md#cast) accepts a Path as its first argument. `toBase` returns a plain Collection.
