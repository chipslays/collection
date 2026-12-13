# Paths and wildcards

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

A path describes how to move from one value to another. Start with a string for fixed fields. Use a [Path object](reference/selectors.md) when part of the address comes from data.

## Basics

```php
return collection(['user' => ['id' => 7]])->get('user.id', 0);
// => 7
```

| Selector | Read |
|---|---|
| `users.0.name` | One field at a numeric position |
| `users.*.name` | Names under their original row keys |
| `users.*[id].name` | Names indexed by each user's ID |
| `**.name` | Names anywhere, keyed by their full paths |
| `hosts.example\.org` | A key containing a literal dot inside hosts |

## Wildcards

A star visits one level. Each extra star creates another level of results. `users.*.emails.*.address` keeps the user keys and then the email keys. A missing child is skipped. `set('users.*.active', true)` updates all users. `forget('users.*')` leaves an empty users container.

## Named wildcards `*[field]`

```php
$body = '{"users":[{"id":7,"profile":{"name":"Ada"}}]}';
return Collection::fromJson($body)->get('users.*[id].profile.name');
// => [7 => 'Ada']
```

The index field can be nested, as in `*[profile.uuid]`. If the field is absent, that child keeps its source key. Repeated result keys collide. Use `keyByOrFail` when IDs must be unique. For writes, existence checks and removal the named form acts like a plain star.

## Recursive descent `**`

```php
return collection(['a' => ['id' => 7]])->get(Path::of()->recursive()->key('id'));
// => ['a.id' => 7]
```

A recursive selector checks the current node and its descendants. Results use full paths, with `\@` for the root. Recursive writes affect existing matches only. Prefer a specific prefix when the location is known.

## Matching concrete paths

```php
$hit = collection(['x' => ['id' => 2]])->matchPaths('**.id')[0];
return [$hit['path']->segments(), $hit['value']];
// => [['x', 'id'], 2]
```

Each hit contains a reusable Path and a value. Pass the Path back to `get` or `set` to address exactly that hit, even when keys contain punctuation.

## Objects, ArrayAccess and nested collections

Reads traverse public properties, ArrayAccess implementations and nested collections. A wildcard can enumerate a Traversable or public properties. An ArrayAccess implementation alone does not guarantee enumeration. Direct writes through an object can be visible outside the collection. Respect property types and readonly constraints.

## Keys containing dots

An exact root key wins for a plain `get('user.id')`. Use `Path::of('user', 'id')` to force a nested read or `Path::of('user.id')` to require the literal key.

## Literal Path objects

```php
$rows = collection([['user.id' => 9, 'user' => ['id' => 1]]]);
return $rows->pluck(Path::of('user.id'))->all();
// => [9]
```

## Building and parsing paths

```php
return collection([['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']])->get(Path::of()->wildcard('id')->key('name'));
// => [1 => 'Zoe', 2 => 'Ada']
```

Build from the root with `Path::of()`. Add exact keys with `key`, visit children with `wildcard` or descend with `recursive`. `append` combines paths. Each step returns a new object. `Path::parse` interprets selector syntax and `isLiteral` reports whether there are only literal segments.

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

## Custom wildcard and delimiter

```php
return (new Collection(['a' => ['b' => 1]], delimiter: '/'))->get('a/b');
// => 1
```

Keep query syntax consistent with the collection settings. `Path::parse('rows/#/id', wildcard: '#', delimiter: '/')` compiles the selector independently. CSV uses `pathDelimiter` for fields and `delimiter` for columns.

## ArrayAccess

```php
$c = collection(['user' => ['id' => 7]]);
return $c['user.id'];
// => 7
```

Use `unset($row['user.name'])` to forget a field. For a stored null use `has` rather than `isset`.

## Where paths work

See [read and write](reading-writing.md), [filters](filtering.md), [casting](reshaping.md), [grouping](sorting-grouping.md) and [keyed joins](reference/joins.md). Higher-order access accepts a path in braces, for example `$rows->sum->{'stats.score'}`.

## Performance

Plain array lookups follow the path segments. Recursive descent visits the reachable tree and accumulates results. Repeated references on the current branch stop descent. A broad wildcard can allocate a large result even inside one streamed row.
