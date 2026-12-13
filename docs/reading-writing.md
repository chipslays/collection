# Read, update and export data

[Docs](README.md) · [Methods](methods.md) · [Run examples](getting-started.md#running-examples)

A collection can represent one document or a list of rows. Ask about the document with `get` and about each row with `pluck`. See [reading](reference/reading.md), [writing](reference/writing.md) and [conversion](reference/strings.md).

## Reading

```php
$body = '{"users":[{"id":7,"profile":{"name":"Ada"}}]}';
return Collection::fromJson($body)->get('users.*[id].profile.name');
// => [7 => 'Ada']
```

Use `getMany` to project several named paths in one call. A closure fallback is useful when computing a default would be expensive.

```php
return collection(['id' => 7])->getMany(['id', 'email'], 'unknown');
// => ['id' => 7, 'email' => 'unknown']
```

<a id="iteration" name="iteration"></a>

## Checking

`has` checks existence, including null values. `isset` tests for a non-null result. Use `hasAny` for alternatives and `hasAll` for mandatory keys. A required read with `getOrFail` raises an exception instead of inventing a value.

## Writing (in place)

```php
$c = collection(['token' => 1]);
$token = $c->pull('token');
return [$token, $c->all()];
// => [1, []]
```

`pull` returns what it removed. Use `forget` to chain updates. `set('profile.name', 'Ada', overwrite: false)` respects an explicit null. To change one nested value through ArrayAccess, assign directly to the whole path, as in `$row['profile.name'] = 'Ada'`.

## Copying

```php
$event = collection(['session' => ['token' => 'abc'], 'id' => 7]);
return $event->redact(['session.token'])->all();
// => ['session' => ['token' => '[REDACTED]'], 'id' => 7]
```

`copy` copies nested collections too. Other objects remain shared. If a callback edits a shared object, both collections can observe it. Use path-based transformations to clone along the write path.

## Converting

```php
$users = collection([7 => ['id' => 7, 'token' => 'private']]);
return $users->select(['id'])->values()->toJson();
// => '[{"id":7}]'
```

`all` exposes the stored items. `toArray` converts nested arrayable values. `toJson` and `toPrettyJson` accept encoding flags and a maximum depth. Invalid data can throw `JsonException`. For string output, HTML escaping and JSON serialization serve different purposes.


## Quick reference

- <a id="get" name="get"></a>[get()](reference/reading.md#get)
- <a id="getorfail" name="getorfail"></a>[getOrFail()](reference/reading.md#getorfail)
- <a id="getmany" name="getmany"></a>[getMany()](reference/reading.md#getmany)
- <a id="redact" name="redact"></a>[redact()](reference/cleaning.md#redact)
- <a id="diffpaths" name="diffpaths"></a>[diffPaths()](reference/cleaning.md#diffpaths)
- <a id="matchpaths" name="matchpaths"></a>[matchPaths()](reference/reading.md#matchpaths)
- <a id="collect" name="collect"></a>[collect()](reference/creation.md#collect)
- <a id="all--toarray" name="all--toarray"></a>[all()](reference/reading.md#all) · [toArray()](reference/strings.md#toarray)
- <a id="keys" name="keys"></a>[keys()](reference/reading.md#keys)
- <a id="values" name="values"></a>[values()](reference/reading.md#values)
- <a id="count" name="count"></a>[count()](reference/reading.md#count)
- <a id="has" name="has"></a>[has()](reference/reading.md#has)
- <a id="hasany" name="hasany"></a>[hasAny()](reference/reading.md#hasany)
- <a id="hasall--haskey" name="hasall--haskey"></a>[hasAll()](reference/reading.md#hasall) · [hasKey()](reference/reading.md#haskey)
- <a id="isempty--isnotempty" name="isempty--isnotempty"></a>[isEmpty()](reference/reading.md#isempty) · [isNotEmpty()](reference/reading.md#isnotempty)
- <a id="islist--isassoc" name="islist--isassoc"></a>[isList()](reference/reading.md#islist) · [isAssoc()](reference/reading.md#isassoc)
- <a id="set--put" name="set--put"></a>[set()](reference/writing.md#set) · [put()](reference/writing.md#put)
- <a id="getorput" name="getorput"></a>[getOrPut()](reference/writing.md#getorput)
- <a id="forget--remove" name="forget--remove"></a>[forget()](reference/writing.md#forget) · [remove()](reference/writing.md#remove)
- <a id="pull" name="pull"></a>[pull()](reference/writing.md#pull)
- <a id="push--add" name="push--add"></a>[push()](reference/writing.md#push) · [add()](reference/writing.md#add)
- <a id="prepend--unshift" name="prepend--unshift"></a>[prepend()](reference/writing.md#prepend) · [unshift()](reference/writing.md#unshift)
- <a id="pop--shift" name="pop--shift"></a>[pop()](reference/writing.md#pop) · [shift()](reference/writing.md#shift)
- <a id="splice" name="splice"></a>[splice()](reference/writing.md#splice)
- <a id="transform" name="transform"></a>[transform()](reference/writing.md#transform)
- <a id="clear" name="clear"></a>[clear()](reference/writing.md#clear)
- <a id="insert" name="insert"></a>[insert()](reference/writing.md#insert)
- <a id="copy" name="copy"></a>[copy()](reference/writing.md#copy)
- <a id="tojson--toprettyjson" name="tojson--toprettyjson"></a>[toJson()](reference/strings.md#tojson) · [toPrettyJson()](reference/strings.md#toprettyjson)
- <a id="jsonserialize" name="jsonserialize"></a>[jsonSerialize()](reference/strings.md#jsonserialize)
- <a id="string-cast" name="string-cast"></a>[cast()](reference/reshaping.md#cast)
- <a id="tobase" name="tobase"></a>[toBase()](reference/creation.md#tobase)
