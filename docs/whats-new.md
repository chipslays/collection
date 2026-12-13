# What's new in 2.1.0

[Getting started](getting-started.md) · [All methods](methods.md) · [Cookbook](cookbook.md)

## Stream files and generators

Start with [LazyCollection](lazy.md) to process data on demand. Try [reading a semicolon export](cookbook.md#read-a-semicolon-export), [finding errors in logs](cookbook.md#find-errors-in-a-log) or [processing bounded batches](cookbook.md#process-bounded-batches). Call [remember](reference/streams.md#remember) before a first pass if you need to replay a one-shot source.

## Query nested records

Build [reusable paths](paths.md#building-and-parsing-paths) with literal keys and selectors. Read multiple fields with [getMany](reference/reading.md#getmany), [filter parents by their children](cookbook.md#keep-only-parents-with-a-paid-order) or [distinguish missing fields from nulls](cookbook.md#find-records-that-omitted-an-email).

## Prepare data for export

[Remove nulls](reference/cleaning.md#compactrecursive), [fill gaps in configuration](cookbook.md#merge-configuration-defaults) or [emit a row for each child](cookbook.md#produce-one-row-per-tag). Use [strict casts](reshaping.md#strict-conversion) to reject ambiguous values before building a report.

## Combine and audit data

[Join related records](combining.md#match-rows-by-identity), [build a sales matrix](cookbook.md#build-a-sales-matrix) or [compare snapshots](cookbook.md#audit-two-snapshots). When IDs must be unique, [catch collisions](cookbook.md#reject-duplicate-identifiers) before writing an index.
