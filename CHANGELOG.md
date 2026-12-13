# Changelog

## 2.0.1 (unreleased)

### Added

- Reusable queries with `Path::parse()`, `key()`, `append()`, `wildcard()`, `recursive()` and `isLiteral()`.
- `getMany()`, `whereHas()`, `mapKeysRecursive()`, `redact()`, `diffPaths()`, `pivot()`, `leftJoinBy()`, `semiJoinBy()` and `antiJoinBy()`.
- `LazyCollection`, `Collection::lazy()` and replayable streams with `remember()`.
- `getOrFail()`, `wherePresent()` and `whereMissing()` distinguish missing paths from stored nulls.
- `keyByOrFail()` rejects invalid and duplicate array keys, including collisions between integer and numeric string keys.
- Named `strict_int` and `strict_bool` casters.
- An executable README quickstart, `composer bench` and a million-row streaming check under a 32 MiB memory limit with `composer bench:lazy`.

### Changed

- Single-path `cast()` now accepts `Path`. Subclasses overriding `cast()` must also accept the wider first parameter type.
- `remapStrict()` rejects overlapping target paths before reading any rows. Use distinct targets or ordinary `remap()` when ordered overwrites are intentional.
- Large strict membership filters index scalar candidates. Recursive wildcard traversal yields nodes incrementally.

### Fixed

- Membership filters retain all values when an iterable repeats keys.
- Object conversion skips inaccessible `toArray()` methods and methods requiring arguments, using public properties instead.
- Recursive wildcard queries terminate on cyclic array references and still visit shared branches.
- `dot()` throws `InvalidArgumentException` on cyclic arrays and nested collections.

## [2.0.0](https://github.com/chipslays/collection/tree/2.0.0) — 2026-12-12

[Documentation](https://github.com/chipslays/collection/tree/2.0.0/docs) · [Changes since 1.0.0](https://github.com/chipslays/collection/compare/1.0.0...2.0.0)

### Added

- Literal keys with `Path::of()` and reusable concrete matches with `matchPaths()`.
- `renameStrict()` detects occupied destinations. `remapStrict()` requires source paths and preserves explicit nulls.
- `joinBy()` matches integer and string keys strictly and preserves every matching pair.
- `chunkBy()`, `reduceWithKeys()`, `reduceInto()` and `getCachingIterator()`.
- PHPDoc generics for collection keys and values, type inference tests and a Laravel compatibility guide.

### Changed

- Path-aware methods such as `get()`, `set()` and `has()` accept `Path` objects. Subclasses overriding these methods must accept the expanded signatures.

### Fixed

- Corrected wildcard handling in `getOrPut()`, including one-shot iterators and lazy defaults.
- Fixed parent matching in `toTree()` for missing parents and large integer IDs.
- Corrected numeric string handling in `median()`, closure comparisons in `mode()` and sort direction for custom comparators.

## [1.0.0](https://github.com/chipslays/collection/tree/1.0.0) — 2026-10-07

Initial tagged release.
