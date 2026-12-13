# Transform and clean records

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Mapping](reference/mapping.md) · [Cleaning](reference/cleaning.md) · [Structure](reference/structure.md)

## Mapping

```php
$input = collection(['name' => ' Ada ', 'age' => '0', 'note' => ' ']);
return $input->map(fn ($v) => trim($v) === '' ? null : trim($v))->compact()->all();
// => ['name' => 'Ada', 'age' => '0']
```

`map` preserves keys. `mapWithKeys` lets a callback supply new keys. Repeated keys overwrite earlier results. `mapToGroups` retains a collection of values per key. `filterMap` drops exactly false and null results.

## Paths inside items

```php
return collection([['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']])->mapPath('name', strtoupper(...))->all();
// => [['id' => 1, 'name' => 'ZOE'], ['id' => 2, 'name' => 'ADA']]
```

`mapPath` accepts a string, integer, literal segments or a [Path](reference/selectors.md). Apply multiple field operations with `evolve`. For type conversion see [cast](reshaping.md#cast).

## Cleaning nested data

```php
$config = collection(['mail' => ['sender' => null]]);
return $config->defaultsRecursive(['mail' => ['sender' => 'bot', 'port' => 25]])->all();
// => ['mail' => ['sender' => null, 'port' => 25]]
```

`defaults` fills only top-level gaps. Its recursive counterpart descends into matching containers. `compactRecursive` removes nulls at every level. Order matters. Compacting before filling defaults makes previously null keys eligible.

## Reshaping

`dot` flattens a document into named paths. `undot` rebuilds the hierarchy. `flatten` discards keys across levels. `collapse` combines one level. `transpose` turns rows into columns and pads missing cells with null.

### expand()

```php
return collection([['sku' => 'A', 'tags' => ['sale', 'new']]])
    ->expand('tags')->all();
// => [['sku' => 'A', 'tags' => 'sale'], ['sku' => 'A', 'tags' => 'new']]
```

Parents without children are omitted unless `preserveEmpty: true` is set. Use an explicit child path. To transform each child before emitting it, use `flatMap`.

## Folding

```php
return collection([10, -3, 5])->scan(fn ($balance, $delta) => $balance + $delta, 0)->all();
// => [10, 7, 12]
```

`scan` keeps intermediate states. `reduce` returns only the final state. Choose an initial value that makes sense for no rows. Use `reduceSpread` for multiple running totals and `reduceInto` for a mutable accumulator.

## Strings

```php
return collection(['a', 'b', 'c'])->join(', ', ' and ');
// => 'a, b and c'
```

Use `implode('name', ', ')` to read a field from every row first. [String reference](reference/strings.md).


## Quick reference

- <a id="map" name="map"></a>[map()](reference/mapping.md#map)
- <a id="mapwithkeys" name="mapwithkeys"></a>[mapWithKeys()](reference/mapping.md#mapwithkeys)
- <a id="maptodictionary--maptogroups" name="maptodictionary--maptogroups"></a>[mapToDictionary()](reference/mapping.md#maptodictionary) · [mapToGroups()](reference/mapping.md#maptogroups)
- <a id="mapkeys" name="mapkeys"></a>[mapKeys()](reference/mapping.md#mapkeys)
- <a id="mapkeysrecursive" name="mapkeysrecursive"></a>[mapKeysRecursive()](reference/cleaning.md#mapkeysrecursive)
- <a id="mapspread" name="mapspread"></a>[mapSpread()](reference/mapping.md#mapspread)
- <a id="mapinto" name="mapinto"></a>[mapInto()](reference/mapping.md#mapinto)
- <a id="compact--compactrecursive" name="compact--compactrecursive"></a>[compact()](reference/cleaning.md#compact) · [compactRecursive()](reference/cleaning.md#compactrecursive)
- <a id="flatmap" name="flatmap"></a>[flatMap()](reference/mapping.md#flatmap)
- <a id="filtermap" name="filtermap"></a>[filterMap()](reference/mapping.md#filtermap)
- <a id="mappath" name="mappath"></a>[mapPath()](reference/mapping.md#mappath)
- <a id="evolve" name="evolve"></a>[evolve()](reference/mapping.md#evolve)
- <a id="pluck" name="pluck"></a>[pluck()](reference/mapping.md#pluck)
- <a id="select" name="select"></a>[select()](reference/reading.md#select)
- <a id="only--except" name="only--except"></a>[only()](reference/reading.md#only) · [except()](reference/reading.md#except)
- <a id="flatten" name="flatten"></a>[flatten()](reference/structure.md#flatten)
- <a id="collapse--collapsewithkeys" name="collapse--collapsewithkeys"></a>[collapse()](reference/structure.md#collapse) · [collapseWithKeys()](reference/structure.md#collapsewithkeys)
- <a id="dot--undot" name="dot--undot"></a>[dot()](reference/structure.md#dot) · [undot()](reference/structure.md#undot)
- <a id="flip" name="flip"></a>[flip()](reference/structure.md#flip)
- <a id="reverse" name="reverse"></a>[reverse()](reference/slicing.md#reverse)
- <a id="transpose" name="transpose"></a>[transpose()](reference/structure.md#transpose)
- <a id="totree" name="totree"></a>[toTree()](reference/structure.md#totree)
- <a id="reduce" name="reduce"></a>[reduce()](reference/mapping.md#reduce)
- <a id="reducewithkeys" name="reducewithkeys"></a>[reduceWithKeys()](reference/mapping.md#reducewithkeys)
- <a id="reduceinto" name="reduceinto"></a>[reduceInto()](reference/mapping.md#reduceinto)
- <a id="reducespread" name="reducespread"></a>[reduceSpread()](reference/mapping.md#reducespread)
- <a id="scan" name="scan"></a>[scan()](reference/mapping.md#scan)
- <a id="join" name="join"></a>[join()](reference/strings.md#join)
- <a id="implode" name="implode"></a>[implode()](reference/strings.md#implode)
