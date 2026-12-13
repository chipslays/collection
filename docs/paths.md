# Paths: Dot-Notation & Wildcards

[👈 Documentation](README.md)

- [Basics](#basics)
- [Wildcards](#wildcards)
- [Named wildcards `*[field]`](#named-wildcards-field)
- [Recursive descent `**`](#recursive-descent-)
- [Matching concrete paths](#matching-concrete-paths)
- [Objects, ArrayAccess and nested collections](#objects-arrayaccess-and-nested-collections)
- [Keys containing dots](#keys-containing-dots)
- [Literal Path objects](#literal-path-objects)
- [Building and parsing paths](#building-and-parsing-paths)
- [Argument forms](#argument-forms)
- [Missing and null values](#missing-and-null-values)
- [Changes in place and copies](#changes-in-place-and-copies)
- [Custom wildcard and delimiter](#custom-wildcard-and-delimiter)
- [ArrayAccess](#arrayaccess)
- [Where paths work](#where-paths-work)

---

## Basics

A path is a list of keys joined by `.`:

```php
$c = Collection::make([
    'user' => ['name' => 'Alice', 'address' => ['city' => 'Berlin']],
]);

$c->get('user.address.city');          // 'Berlin'
$c->get('user.phone', 'n/a');          // 'n/a'
$c->set('user.address.zip', '10115');  // creates missing levels
$c->has('user.address.zip');           // true
$c->forget('user.address');
```

Integer keys work as segments (`users.0.name`) and as whole paths (`get(0)`).

---

## Wildcards

`*` matches every child. The result keeps the original keys, so you always know which value came from which parent:

```php
$c = Collection::make([
    'users' => [
        ['id' => 7, 'name' => 'Alice', 'emails' => [['address' => 'a@x.com']]],
        ['id' => 9, 'name' => 'Bob',   'emails' => [['address' => 'b@x.com'], ['address' => 'b2@x.com']]],
    ],
]);

$c->get('users.*.name');              // [0 => 'Alice', 1 => 'Bob']
$c->get('users.*.emails.*.address');  // [0 => [0 => 'a@x.com'], 1 => [0 => 'b@x.com', 1 => 'b2@x.com']]
```

Wildcards also write and delete:

```php
$c->set('users.*.active', true);    // on every user
$c->forget('users.*.emails');       // from every user
$c->has('users.*.emails');          // true if at least one user has it
```

A trailing wildcard in `forget()` empties the level: `forget('users.*')` leaves `users => []`.

---

## Named wildcards `*[field]`

`*[field]` keys the result by a field of each child instead of the original key. The field may itself be a path.

```php
$c->get('users.*[id].name');              // [7 => 'Alice', 9 => 'Bob']
$c->get('users.*[id].emails.*.address');  // [7 => [...], 9 => [...]]
$c->get('users.*[profile.uuid].name');
```

If the field is missing from a child, that child keeps its original key. For `set`, `has` and `forget` a named wildcard behaves like `*`.

---

## Recursive descent `**`

`**` matches the current node and every node below it, at any depth. It returns an array keyed by the full paths of its matches. Each key can be passed back to `get()`. The root match uses `\@`.

```php
$response->get('**.email');
// [
//     'users.0.email'         => 'a@x',
//     'users.0.profile.email' => 'alice@home',
//     'owner.email'           => 'owner@x',
// ]

$response->has('**.password');              // is there a password anywhere?
```

Writes apply to every existing match (`set` never creates new keys under `**`):

```php
$payload->set('**.password', '***');         // mask before logging
$payload->forget('**.internal');             // strip at any depth
$payload->mapPath('**.price', fn($p) => round($p, 2));
$payload->rename('**.e_mail', '**.email');
$payload->only('**.id');                     // keep only ids, structure preserved
```

When `set()` matches both a parent and a descendant, it replaces the parent as a whole. Replacing the collection root with `set('**', $items)` requires an array.

Recursive descent stops at object cycles and still follows separate paths to a shared object. With a custom wildcard, use the doubled token (`##` for `#`).

---

## Matching concrete paths

`matchPaths()` returns a collection of `['path' => Path, 'value' => mixed]` pairs in traversal order. Each concrete path appears once, including matches whose value is `null`. Missing paths yield an empty collection. Named wildcards keep the original segments in each `Path`.

```php
$payload->matchPaths('**.email')
    ->filter(fn ($match) => $match['value'] === null)
    ->each(fn ($match) => $payload->forget($match['path']));
```

Pass a returned path directly to `get()` or `set()` on array keys and accessible object properties. Wildcards can also enumerate entries of read-only iterators. Access to those entries depends on the iterator's key access methods.

---

## Objects, ArrayAccess and nested collections

Paths go through public object properties, `ArrayAccess` objects (`ArrayObject`, Eloquent models…) and nested collections:

```php
$c = Collection::make([
    'order'    => $orderDto,                      // public properties
    'settings' => new ArrayObject(['theme' => 'dark']),
    'groups'   => $users->groupBy('role'),        // collection of collections
]);

$c->get('order.customer.email');
$c->get('settings.theme');
$c->get('groups.admin.0.name');
```

Wildcards iterate arrays, collections, `Traversable` objects and public object properties.

`set()` and `forget()` write into objects in place. Methods that return a **new** collection (`mapPath`, `except`, `toTree`) clone objects on the path instead of mutating the originals.

A `readonly` property can hold a mutable object. `set()` and `forget()` can change that object's children in place. Operations that would have to replace the property value, including copying and changing the object through that property, throw an `Error`.

---

## Keys containing dots

An ordinary string path resolves to an exact top-level key first. This also covers keys that contain dots:

```php
Collection::make(['example.com' => 1])->get('example.com'); // 1
```

Deeper in the structure, escape the delimiter (or the wildcard) with a backslash:

```php
$c->get('hosts.example\.com.ip');
$c->set('hosts.example\.com.ip', '1.1.1.1');
$c->get('patterns.\*');             // the literal key '*'
```

Within an ordinary path, `\.`, `\*`, `\[` and `\\` are escapes. Other backslashes are kept, so class names like `App\Models\User` work as keys. Brackets in a plain key such as `field[1]` are literal.

A path starting with `\@/` uses literal, slash-separated segments. Encode special characters within each segment as with PHP's `rawurlencode()`. For example, `\@/a/b` reads the nested key even if a top-level key named `a.b` also exists, and `\@/a%2Fb` reads a single key named `a/b`. Recursive descent and `dot()` use this form when an ordinary path would be ambiguous.

---

## Literal Path objects

`Collection\Path::of()` accepts individual string or integer keys. Each argument is one segment. Dots, wildcards, brackets and backslashes inside a segment are ordinary characters.

```php
use Collection\Path;

$path = Path::of('hosts', 'example.com', 'ip');
$c->get($path);
$c->set($path, '1.1.1.1');
$rows->pluck($path);
$rows->sortBy($path);
$rows->groupBy($path);
```

String paths keep their existing syntax and behavior. Use `Path::of()` for literal keys and `Path::parse()` for reusable queries such as `users.*.email`. Both forms represent a single path in `sortBy()` and `groupBy()`.

`$path->segments()` returns the keys as a list. `Path::of()` with no arguments addresses the root. Writing to the collection root through that path requires an array, and forgetting the root clears the collection.

---

## Building and parsing paths

The builders below are new in **2.0.1** (unreleased). Literal paths created with `Path::of()` are available in **2.0.0**.

```php
use Collection\Path;

$users = Path::of('users');
$emails = $users->wildcard('id')->key('email');
$data->get($emails); // users.*[id].email

$all = Path::of()->recursive()->key('email'); // **.email
$hosts = Path::parse('servers.*')->append(Path::of('example.com', 'ip'));
$data->get($hosts);

$path = Path::parse('users/#[id]/email', wildcard: '#', delimiter: '/');
$data->get($path); // the parsed selectors work with any collection delimiter
```

`of()` and `key()` always treat input as literal, including dots, `*` and numeric keys. `parse()` uses the same grammar as string paths. A parsed query explicitly selects the nested path even if the collection has an exact top-level key with the same spelling. `parse('\@')` addresses the root.

Each builder returns a new path. `wildcard()` preserves child keys. Pass a path string, integer or another `Path` to index matches by a field. For a literal dotted field use `wildcard(Path::of('meta.id'))`. `recursive()` adds recursive descent. `append()` concatenates two paths. `isLiteral()` indicates whether every segment is a plain key. `segments()` preserves the keys of a literal path. Selector entries in a query are internal representations.

Pass a `Path` directly to reads, writes, `where`, `pluck`, `mapPath`, single-path `cast`, or as a source in `remap`. Use strings for array keys in mapping definitions.

## Argument forms

| Method family | String argument | Array argument | `Path` argument |
|---|---|---|---|
| `get`, `getOrFail`, `set`, `put`, `pull`, `getOrPut`, `collect`, `keys`, `count` | One path, with exact top-level key precedence | — | One explicit path |
| `matchPaths` | One path or wildcard query | The literal segments of one path | One explicit path |
| `has`, `hasAny`, `forget`, `only`, `except` | One path | Several paths | One explicit path |
| `select` | One path inside an item | Several paths | Pass in the array of paths |
| `pluck`, `sum`, `value`, `find`, `mapPath`, `wherePresent`, `whereMissing`, `keyByOrFail` | One path inside an item | The literal segments of one path | One explicit path |
| `sortBy`, `sortByDesc` | One sort path | Several sort criteria | One literal sort path |
| `groupBy` | One group path | Several grouping levels | One literal group path |

`select()`, `pluck()` and the other item methods apply paths to each item. For example, `pluck(Path::of('hosts', 'example.com'))`, `pluck(['hosts', 'example.com'])` and `pluck('hosts.example\.com')` all read the literal `example.com` key inside `hosts`.

## Missing and null values

- `get()` and `value()` return a stored `null`. They evaluate the default only if there is no match. `value()` checks items in order and returns the first existing match.
- `has()` counts a stored `null` as present. `isset($c[$path])` checks whether `get($path)` returns a non-null result.
- `get('items.*.email')` preserves the keys of matches, including matches with a `null` email. It skips children with a missing email. A trailing `*` on an empty container returns an empty array, and `has()` reports no matches there.
- `pluck()` and `whereNull()` treat missing item paths as `null`. Use `wherePresent()` and `whereMissing()` to separate the two cases. `getOrFail()` throws if there is no concrete match.
- `get()`, `get(null)` and `get('\@')` read the collection root. `get('')` reads the empty-string key.

## Changes in place and copies

- `set()`, `put()`, `forget()`, `remove()`, `pull()`, `getOrPut()` and bracket writes change the current collection. Setting a path with `overwrite: false` preserves existing values, including `null`. `getOrPut()` returns an existing `null` without evaluating the fallback.
- `only()`, `except()`, `select()`, `mapPath()`, `rename()`, `remap()`, `remapStrict()` and `cast()` return a new collection. When a copy operation writes through an object, it clones objects along that write path. Objects carried into the result directly can still be shared.

---

## Custom wildcard and delimiter

```php
$c = new Collection($data, wildcard: '#', delimiter: '/');
$c->get('users/#/name');

$c = Collection::make($data, '*', '->');
$c->get('user->address->city');
```

Both are kept by every collection derived from this one. They must be non-empty, must not overlap and must not contain a backslash.

---

## ArrayAccess

```php
$c['user.name'];            // get('user.name')
$c['user.name'] = 'Alice';  // set('user.name', 'Alice')
$c[] = 'pushed';            // push('pushed')
isset($c['user.name']);     // path exists AND value is not null
unset($c['user.name']);     // forget('user.name')
```

`$c->has('path')` checks only that the key exists (a `null` value counts as present); `isset()` also requires a non-null value.

---

## Where paths work

Anywhere a method takes a key, field or "by" argument:

- reading/writing: `get`, `getOrFail`, `matchPaths`, `set`, `put`, `has`, `hasAny`, `forget`, `pull`, `getOrPut`, `count`, `keys`, `collect`, `only`, `except`
- per item: `where*`, `filter`, `reject`, `contains`, `every`, `firstWhere`, `sole`, `partition`, `pluck`, `select`, `value`, `find`, `mapPath`, `evolve`, `chunkBy`
- reshaping: [`rename`, `remap`, `remapStrict`, `cast`](reshaping.md)
- combining: [`joinBy`](combining.md#joinby)
- grouping/sorting: `groupBy`, `keyBy`, `keyByOrFail`, `countBy`, `sortBy`, `unique`, `duplicates`
- aggregates: `sum`, `avg`, `min`, `max`, `minBy`, `maxBy`, `median`, `mode`, `standardDeviation`, `percentage`
- higher-order messages: `$users->sum->{'stats.score'}`

---

## Performance

Plain paths over arrays use native array access. Recursive descent (`**`) visits nodes incrementally and collects matches in traversal order. Repeated object and array references on the current branch stop descent. A shared subtree can still match under different parents.

Run `composer bench` from a source checkout, or `php benchmarks/collections.php 20000 7` to set the row count and number of timed runs. The [benchmark](../benchmarks/collections.php) reports the first call, median time and peak additional PHP memory per operation. First calls share the same process and path cache. Membership cases include index construction and compare misses and early matches against a linear scan. Results depend on input distribution and PHP configuration.
