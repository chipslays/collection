# Choose a method

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

Use this guide when several methods look plausible. [All signatures](methods.md) · [Recipes](cookbook.md)

## Choose a collection

For an in-memory list that needs sorting or random access, use [Collection](getting-started.md). For a file, cursor or potentially infinite generator, start with [LazyCollection](lazy.md). To sort a small sample, take a limited prefix before `collect()`.

## Choose an operation

| Goal | Use | Important distinction |
|---|---|---|
| Change each value | [map](reference/mapping.md#map) | Returns a new collection. [transform](reference/writing.md#transform) replaces stored values. [each](reference/mapping.md#each) runs side effects. |
| Keep selected rows | [where](reference/filtering.md#where) | Two arguments compare loosely. [filter](reference/filtering.md#filter) compares strictly in its two-argument form. [reject](reference/filtering.md#reject) excludes matches. |
| Find one match | [first](reference/finding.md#first) | [firstOrFail](reference/finding.md#firstorfail) requires a match. [sole](reference/finding.md#sole) also rejects duplicates. |
| Read a document | [get](reference/reading.md#get) | [getOrFail](reference/reading.md#getorfail) requires a path. [getMany](reference/reading.md#getmany) projects multiple paths. |
| Combine settings | [defaults](reference/cleaning.md#defaults) | First value wins. [replace](reference/combining.md#replace) favors incoming keys. [merge](reference/combining.md#merge) appends numeric values. |
| Reduce nesting | [flatten](reference/structure.md#flatten) | [collapse](reference/structure.md#collapse) removes one level. [flatMap](reference/mapping.md#flatmap) maps first. [expand](reference/cleaning.md#expand) keeps parent fields. |
| Index a list | [keyBy](reference/grouping.md#keyby) | One row per key. [groupBy](reference/grouping.md#groupby) keeps every row. [pluck](reference/mapping.md#pluck) selects one value per key. |
| Build a response | [remap](reference/reshaping.md#remap) | [remapStrict](reference/reshaping.md#remapstrict) requires sources. [map](reference/mapping.md#map) allows arbitrary logic. |

## See the difference

```php
$rows = collection([['id' => 1], ['id' => '1']]);

return [
    $rows->where('id', 1)->count(),
    $rows->filter('id', 1)->count(),
    $rows->reject('id', 1)->count(),
];
// => [2, 1, 1]
```
