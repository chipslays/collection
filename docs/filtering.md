# Filter and find rows

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

[Filter reference](reference/filtering.md) · [Finding reference](reference/finding.md) · [Comparison rules](getting-started.md#conditions-where-style-arguments)

## Filtering

`filter()` removes all PHP-falsy values including `'0'`. Pass a predicate to make the rule explicit. Use `reject` to keep the complement and `partition` when both sets matter.

```php
return collection([1, 2, 3])->partition(fn ($n) => $n % 2 === 1)->all();
// => [[0 => 1, 2 => 3], [1 => 2]]
```

### Missing or explicitly null

```php
$updates = collection([['id' => 1, 'email' => null], ['id' => 2]]);
return $updates->whereMissing('email')->pluck('id')->all();
// => [2]
```

`whereNull` accepts both cases. Chain `wherePresent('email')->whereNull('email')` to isolate explicit nulls. Use `whereStrict` for a typed comparison and `whereInStrict` for a typed allowlist. Range checks include both bounds.

### Nested children

```php
$users = collection([
    ['id' => 1, 'orders' => [['paid' => true]]],
    ['id' => 2, 'orders' => []],
]);
return $users->whereHas('orders', 'paid', true)->pluck('id')->all();
// => [1]
```

A query callback can inspect the complete set of children. Use `whereHas` when the result should still contain whole parents. Use [expand](transforming.md#expand) to return a row per child.

### Text searches

```php
return collection([['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']])->whereStartsWith('name', 'a', ignoreCase: true)->all();
// => [1 => ['id' => 2, 'name' => 'Ada']]
```

Use `whereContains` for substrings, `whereEndsWith` for suffixes and `whereMatches` for PCRE patterns with delimiters. Invalid patterns raise `InvalidArgumentException`.

## Taking runs

```php
return collection([1, 2, 3, 1])->takeUntil(fn ($n) => $n === 3)->all();
// => [1, 2]
```

A run stops at its first boundary. Later items do not restart it. Use `filter` to test every item independently.

## Finding one item

`first` and `last` accept a predicate and fallback. `firstWhere` uses field conditions. `sole` enforces exactly one matching row. Use `search` with a strict check against false because zero is a valid key.

```php
return collection([['id' => 1, 'name' => 'Zoe'], ['id' => 2, 'name' => 'Ada']])->sole('id', 2);
// => ['id' => 2, 'name' => 'Ada']
```

## Yes/no questions

Use `contains` for at least one match, `every` for all rows, and `hasSole` for exactly one. On empty input `every` succeeds. Add `isNotEmpty` if the rule also requires data.


## Quick reference

- <a id="filter" name="filter"></a>[filter()](reference/filtering.md#filter)
- <a id="reject" name="reject"></a>[reject()](reference/filtering.md#reject)
- <a id="where" name="where"></a>[where()](reference/filtering.md#where)
- <a id="wherehas" name="wherehas"></a>[whereHas()](reference/filtering.md#wherehas)
- <a id="wherestrict" name="wherestrict"></a>[whereStrict()](reference/filtering.md#wherestrict)
- <a id="wherein--wherenotin" name="wherein--wherenotin"></a>[whereIn()](reference/filtering.md#wherein) · [whereNotIn()](reference/filtering.md#wherenotin)
- <a id="wherepresent--wheremissing" name="wherepresent--wheremissing"></a>[wherePresent()](reference/filtering.md#wherepresent) · [whereMissing()](reference/filtering.md#wheremissing)
- <a id="wherenull--wherenotnull" name="wherenull--wherenotnull"></a>[whereNull()](reference/filtering.md#wherenull) · [whereNotNull()](reference/filtering.md#wherenotnull)
- <a id="wherebetween--wherenotbetween" name="wherebetween--wherenotbetween"></a>[whereBetween()](reference/filtering.md#wherebetween) · [whereNotBetween()](reference/filtering.md#wherenotbetween)
- <a id="wherecontains--wherestartswith--whereendswith" name="wherecontains--wherestartswith--whereendswith"></a>[whereContains()](reference/filtering.md#wherecontains) · [whereStartsWith()](reference/filtering.md#wherestartswith) · [whereEndsWith()](reference/filtering.md#whereendswith)
- <a id="wherematches" name="wherematches"></a>[whereMatches()](reference/filtering.md#wherematches)
- <a id="whereinstanceof" name="whereinstanceof"></a>[whereInstanceOf()](reference/filtering.md#whereinstanceof)
- <a id="unique" name="unique"></a>[unique()](reference/grouping.md#unique)
- <a id="duplicates" name="duplicates"></a>[duplicates()](reference/grouping.md#duplicates)
- <a id="takeuntil--takewhile--skipuntil--skipwhile" name="takeuntil--takewhile--skipuntil--skipwhile"></a>[takeUntil()](reference/slicing.md#takeuntil) · [takeWhile()](reference/slicing.md#takewhile) · [skipUntil()](reference/slicing.md#skipuntil) · [skipWhile()](reference/slicing.md#skipwhile)
- <a id="first--last" name="first--last"></a>[first()](reference/finding.md#first) · [last()](reference/finding.md#last)
- <a id="firstwhere" name="firstwhere"></a>[firstWhere()](reference/filtering.md#firstwhere)
- <a id="firstorfail" name="firstorfail"></a>[firstOrFail()](reference/finding.md#firstorfail)
- <a id="sole" name="sole"></a>[sole()](reference/finding.md#sole)
- <a id="value" name="value"></a>[value()](reference/finding.md#value)
- <a id="find" name="find"></a>[find()](reference/finding.md#find)
- <a id="firstkey--lastkey" name="firstkey--lastkey"></a>[firstKey()](reference/finding.md#firstkey) · [lastKey()](reference/finding.md#lastkey)
- <a id="search" name="search"></a>[search()](reference/finding.md#search)
- <a id="after--before" name="after--before"></a>[after()](reference/finding.md#after) · [before()](reference/finding.md#before)
- <a id="contains" name="contains"></a>[contains()](reference/finding.md#contains)
- <a id="containsstrict" name="containsstrict"></a>[containsStrict()](reference/filtering.md#containsstrict)
- <a id="doesntcontain" name="doesntcontain"></a>[doesntContain()](reference/finding.md#doesntcontain)
- <a id="every" name="every"></a>[every()](reference/finding.md#every)
- <a id="hassole--hasmany" name="hassole--hasmany"></a>[hasSole()](reference/finding.md#hassole) · [hasMany()](reference/finding.md#hasmany)
