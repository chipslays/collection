# Method index

[Documentation](README.md) · [Choose a method](choosing.md)

Select a class to open its signature and working example. The lazy version can differ in accepted arguments, keys and memory use.

[Magic](#magic) · [A](#a) · [B](#b) · [C](#c) · [D](#d) · [E](#e) · [F](#f) · [G](#g) · [H](#h) · [I](#i) · [J](#j) · [K](#k) · [L](#l) · [M](#m) · [N](#n) · [O](#o) · [P](#p) · [R](#r) · [S](#s) · [T](#t) · [U](#u) · [V](#v) · [W](#w) · [Z](#z)

## Magic

- `__call()` · [Collection](reference/extensions.md#__call) · [HigherOrderCollectionProxy](reference/support.md#__call)
- `__callStatic()` · [Collection](reference/extensions.md#__callstatic)
- `__construct()` · [Collection](reference/creation.md#__construct) · [LazyCollection](reference/streams.md#__construct) · [HigherOrderCollectionProxy](reference/support.md#higherordercollectionproxy__construct) · [CsvException](reference/support.md#csvexception__construct) · [ItemNotFoundException](reference/support.md#itemnotfoundexception__construct) · [MultipleItemsFoundException](reference/support.md#multipleitemsfoundexception__construct)
- `__get()` · [Collection](reference/extensions.md#__get) · [HigherOrderCollectionProxy](reference/support.md#__get)
- `__toString()` · [Collection](reference/strings.md#__tostring)

## A

- `add()` · [Collection](reference/writing.md#add)
- `after()` · [Collection](reference/finding.md#after)
- `all()` · [Collection](reference/reading.md#all) · [LazyCollection](reference/streams.md#all)
- `antiJoinBy()` · [Collection](reference/joins.md#antijoinby)
- `append()` · [Path](reference/selectors.md#append)
- `average()` · [Collection](reference/aggregates.md#average)
- `avg()` · [Collection](reference/aggregates.md#avg) · [LazyCollection](reference/streams.md#avg)

## B

- `before()` · [Collection](reference/finding.md#before)

## C

- `cast()` · [Collection](reference/reshaping.md#cast) · [LazyCollection](reference/streams.md#cast) · [Caster](reference/contracts.md#cast)
- `castUsing()` · [Collection](reference/reshaping.md#castusing)
- `chunk()` · [Collection](reference/slicing.md#chunk) · [LazyCollection](reference/streams.md#chunk)
- `chunkBy()` · [Collection](reference/slicing.md#chunkby)
- `chunkWhile()` · [Collection](reference/slicing.md#chunkwhile)
- `clear()` · [Collection](reference/writing.md#clear)
- `collapse()` · [Collection](reference/structure.md#collapse) · [LazyCollection](reference/streams.md#collapse)
- `collapseWithKeys()` · [Collection](reference/structure.md#collapsewithkeys)
- `collect()` · [Collection](reference/creation.md#collect) · [LazyCollection](reference/streams.md#collect)
- `collection()` · [Helpers](reference/contracts.md#collection)
- `combine()` · [Collection](reference/combining.md#combine)
- `compact()` · [Collection](reference/cleaning.md#compact) · [LazyCollection](reference/streams.md#compact)
- `compactRecursive()` · [Collection](reference/cleaning.md#compactrecursive) · [LazyCollection](reference/streams.md#compactrecursive)
- `concat()` · [Collection](reference/combining.md#concat)
- `contains()` · [Collection](reference/finding.md#contains) · [LazyCollection](reference/streams.md#contains)
- `containsManyItems()` · [Collection](reference/finding.md#containsmanyitems)
- `containsOneItem()` · [Collection](reference/finding.md#containsoneitem)
- `containsStrict()` · [Collection](reference/filtering.md#containsstrict)
- `copy()` · [Collection](reference/writing.md#copy)
- `count()` · [Collection](reference/reading.md#count) · [LazyCollection](reference/streams.md#count)
- `countBy()` · [Collection](reference/grouping.md#countby)
- `crossJoin()` · [Collection](reference/combining.md#crossjoin)
- `csv()` · [LazyCollection](reference/streams.md#csv)

## D

- `dd()` · [Collection](reference/pipelines.md#dd)
- `defaults()` · [Collection](reference/cleaning.md#defaults) · [LazyCollection](reference/streams.md#defaults)
- `defaultsRecursive()` · [Collection](reference/cleaning.md#defaultsrecursive) · [LazyCollection](reference/streams.md#defaultsrecursive)
- `diff()` · [Collection](reference/comparisons.md#diff)
- `diffAssoc()` · [Collection](reference/comparisons.md#diffassoc)
- `diffAssocUsing()` · [Collection](reference/comparisons.md#diffassocusing)
- `diffKeys()` · [Collection](reference/comparisons.md#diffkeys)
- `diffKeysUsing()` · [Collection](reference/comparisons.md#diffkeysusing)
- `diffPaths()` · [Collection](reference/cleaning.md#diffpaths)
- `diffUsing()` · [Collection](reference/comparisons.md#diffusing)
- `doesntContain()` · [Collection](reference/finding.md#doesntcontain)
- `doesntContainStrict()` · [Collection](reference/filtering.md#doesntcontainstrict)
- `dot()` · [Collection](reference/structure.md#dot)
- `dump()` · [Collection](reference/pipelines.md#dump)
- `duplicates()` · [Collection](reference/grouping.md#duplicates)
- `duplicatesStrict()` · [Collection](reference/grouping.md#duplicatesstrict)

## E

- `each()` · [Collection](reference/mapping.md#each) · [LazyCollection](reference/streams.md#each)
- `eachSpread()` · [Collection](reference/mapping.md#eachspread)
- `empty()` · [Collection](reference/creation.md#empty)
- `ensure()` · [Collection](reference/pipelines.md#ensure)
- `escapeWhenCastingToString()` · [Collection](reference/strings.md#escapewhencastingtostring)
- `every()` · [Collection](reference/finding.md#every) · [LazyCollection](reference/streams.md#every)
- `evolve()` · [Collection](reference/mapping.md#evolve)
- `except()` · [Collection](reference/reading.md#except)
- `expand()` · [Collection](reference/cleaning.md#expand) · [LazyCollection](reference/streams.md#expand)

## F

- `filter()` · [Collection](reference/filtering.md#filter) · [LazyCollection](reference/streams.md#filter)
- `filterMap()` · [Collection](reference/mapping.md#filtermap) · [LazyCollection](reference/streams.md#filtermap)
- `find()` · [Collection](reference/finding.md#find)
- `first()` · [Collection](reference/finding.md#first) · [LazyCollection](reference/streams.md#first)
- `firstKey()` · [Collection](reference/finding.md#firstkey)
- `firstOrFail()` · [Collection](reference/finding.md#firstorfail) · [LazyCollection](reference/streams.md#firstorfail)
- `firstWhere()` · [Collection](reference/filtering.md#firstwhere) · [LazyCollection](reference/streams.md#firstwhere)
- `flatMap()` · [Collection](reference/mapping.md#flatmap) · [LazyCollection](reference/streams.md#flatmap)
- `flatten()` · [Collection](reference/structure.md#flatten)
- `flip()` · [Collection](reference/structure.md#flip)
- `flushMacros()` · [Collection](reference/extensions.md#flushmacros)
- `forget()` · [Collection](reference/writing.md#forget)
- `forPage()` · [Collection](reference/slicing.md#forpage)
- `fromJson()` · [Collection](reference/creation.md#fromjson)

## G

- `get()` · [Collection](reference/reading.md#get)
- `getCachingIterator()` · [Collection](reference/iteration.md#getcachingiterator)
- `getCount()` · [MultipleItemsFoundException](reference/support.md#getcount)
- `getIterator()` · [Collection](reference/iteration.md#getiterator) · [LazyCollection](reference/streams.md#getiterator)
- `getMany()` · [Collection](reference/reading.md#getmany)
- `getOrFail()` · [Collection](reference/reading.md#getorfail)
- `getOrPut()` · [Collection](reference/writing.md#getorput)
- `groupBy()` · [Collection](reference/grouping.md#groupby)

## H

- `has()` · [Collection](reference/reading.md#has)
- `hasAll()` · [Collection](reference/reading.md#hasall)
- `hasAny()` · [Collection](reference/reading.md#hasany)
- `hasKey()` · [Collection](reference/reading.md#haskey)
- `hasMacro()` · [Collection](reference/extensions.md#hasmacro)
- `hasMany()` · [Collection](reference/finding.md#hasmany)
- `hasSole()` · [Collection](reference/finding.md#hassole)

## I

- `implode()` · [Collection](reference/strings.md#implode)
- `insert()` · [Collection](reference/writing.md#insert)
- `intersect()` · [Collection](reference/comparisons.md#intersect)
- `intersectAssoc()` · [Collection](reference/comparisons.md#intersectassoc)
- `intersectAssocUsing()` · [Collection](reference/comparisons.md#intersectassocusing)
- `intersectByKeys()` · [Collection](reference/comparisons.md#intersectbykeys)
- `intersectUsing()` · [Collection](reference/comparisons.md#intersectusing)
- `isAssoc()` · [Collection](reference/reading.md#isassoc)
- `isEmpty()` · [Collection](reference/reading.md#isempty) · [LazyCollection](reference/streams.md#isempty)
- `isList()` · [Collection](reference/reading.md#islist)
- `isLiteral()` · [Path](reference/selectors.md#isliteral)
- `isNotEmpty()` · [Collection](reference/reading.md#isnotempty) · [LazyCollection](reference/streams.md#isnotempty)

## J

- `join()` · [Collection](reference/strings.md#join)
- `joinBy()` · [Collection](reference/joins.md#joinby)
- `jsonSerialize()` · [Collection](reference/strings.md#jsonserialize) · [LazyCollection](reference/streams.md#jsonserialize)

## K

- `key()` · [Path](reference/selectors.md#key)
- `keyBy()` · [Collection](reference/grouping.md#keyby) · [LazyCollection](reference/streams.md#keyby)
- `keyByOrFail()` · [Collection](reference/grouping.md#keybyorfail)
- `keys()` · [Collection](reference/reading.md#keys) · [LazyCollection](reference/streams.md#keys)
- `ksort()` · [Collection](reference/sorting.md#ksort)

## L

- `last()` · [Collection](reference/finding.md#last) · [LazyCollection](reference/streams.md#last)
- `lastKey()` · [Collection](reference/finding.md#lastkey)
- `lazy()` · [Collection](reference/creation.md#lazy)
- `leftJoinBy()` · [Collection](reference/joins.md#leftjoinby)
- `lines()` · [LazyCollection](reference/streams.md#lines)

## M

- `macro()` · [Collection](reference/extensions.md#macro)
- `make()` · [Collection](reference/creation.md#make) · [LazyCollection](reference/streams.md#make)
- `map()` · [Collection](reference/mapping.md#map) · [LazyCollection](reference/streams.md#map)
- `mapBy()` · [Collection](reference/grouping.md#mapby)
- `mapInto()` · [Collection](reference/mapping.md#mapinto)
- `mapKeys()` · [Collection](reference/mapping.md#mapkeys)
- `mapKeysRecursive()` · [Collection](reference/cleaning.md#mapkeysrecursive)
- `mapPath()` · [Collection](reference/mapping.md#mappath) · [LazyCollection](reference/streams.md#mappath)
- `mapSpread()` · [Collection](reference/mapping.md#mapspread)
- `mapToDictionary()` · [Collection](reference/mapping.md#maptodictionary)
- `mapToGroups()` · [Collection](reference/mapping.md#maptogroups)
- `mapWithKeys()` · [Collection](reference/mapping.md#mapwithkeys)
- `matchPaths()` · [Collection](reference/reading.md#matchpaths)
- `max()` · [Collection](reference/aggregates.md#max) · [LazyCollection](reference/streams.md#max)
- `maxBy()` · [Collection](reference/aggregates.md#maxby)
- `median()` · [Collection](reference/aggregates.md#median)
- `merge()` · [Collection](reference/combining.md#merge)
- `mergeRecursive()` · [Collection](reference/combining.md#mergerecursive)
- `min()` · [Collection](reference/aggregates.md#min) · [LazyCollection](reference/streams.md#min)
- `minBy()` · [Collection](reference/aggregates.md#minby)
- `mixin()` · [Collection](reference/extensions.md#mixin)
- `mode()` · [Collection](reference/aggregates.md#mode)
- `multiply()` · [Collection](reference/structure.md#multiply)

## N

- `nth()` · [Collection](reference/slicing.md#nth)

## O

- `of()` · [Path](reference/selectors.md#of)
- `offsetExists()` · [Collection](reference/iteration.md#offsetexists)
- `offsetGet()` · [Collection](reference/iteration.md#offsetget)
- `offsetSet()` · [Collection](reference/iteration.md#offsetset)
- `offsetUnset()` · [Collection](reference/iteration.md#offsetunset)
- `only()` · [Collection](reference/reading.md#only)

## P

- `pad()` · [Collection](reference/structure.md#pad)
- `paginate()` · [Collection](reference/slicing.md#paginate)
- `parse()` · [Path](reference/selectors.md#parse)
- `partition()` · [Collection](reference/filtering.md#partition)
- `percentage()` · [Collection](reference/aggregates.md#percentage)
- `pipe()` · [Collection](reference/pipelines.md#pipe)
- `pipeInto()` · [Collection](reference/pipelines.md#pipeinto)
- `pipeThrough()` · [Collection](reference/pipelines.md#pipethrough)
- `pivot()` · [Collection](reference/grouping.md#pivot)
- `pluck()` · [Collection](reference/mapping.md#pluck) · [LazyCollection](reference/streams.md#pluck)
- `pop()` · [Collection](reference/writing.md#pop)
- `prepend()` · [Collection](reference/writing.md#prepend)
- `product()` · [Collection](reference/aggregates.md#product)
- `proxy()` · [Collection](reference/extensions.md#proxy)
- `pull()` · [Collection](reference/writing.md#pull)
- `push()` · [Collection](reference/writing.md#push)
- `put()` · [Collection](reference/writing.md#put)

## R

- `random()` · [Collection](reference/slicing.md#random)
- `range()` · [Collection](reference/creation.md#range) · [LazyCollection](reference/streams.md#range)
- `recursive()` · [Path](reference/selectors.md#recursive)
- `redact()` · [Collection](reference/cleaning.md#redact)
- `reduce()` · [Collection](reference/mapping.md#reduce) · [LazyCollection](reference/streams.md#reduce)
- `reduceInto()` · [Collection](reference/mapping.md#reduceinto)
- `reduceSpread()` · [Collection](reference/mapping.md#reducespread)
- `reduceWithKeys()` · [Collection](reference/mapping.md#reducewithkeys)
- `reject()` · [Collection](reference/filtering.md#reject) · [LazyCollection](reference/streams.md#reject)
- `remap()` · [Collection](reference/reshaping.md#remap) · [LazyCollection](reference/streams.md#remap)
- `remapStrict()` · [Collection](reference/reshaping.md#remapstrict) · [LazyCollection](reference/streams.md#remapstrict)
- `remember()` · [LazyCollection](reference/streams.md#remember)
- `remove()` · [Collection](reference/writing.md#remove)
- `rename()` · [Collection](reference/reshaping.md#rename)
- `renameStrict()` · [Collection](reference/reshaping.md#renamestrict)
- `replace()` · [Collection](reference/combining.md#replace)
- `replaceRecursive()` · [Collection](reference/combining.md#replacerecursive)
- `reverse()` · [Collection](reference/slicing.md#reverse)

## S

- `scan()` · [Collection](reference/mapping.md#scan)
- `search()` · [Collection](reference/finding.md#search)
- `segments()` · [Path](reference/selectors.md#segments)
- `select()` · [Collection](reference/reading.md#select)
- `semiJoinBy()` · [Collection](reference/joins.md#semijoinby)
- `set()` · [Collection](reference/writing.md#set)
- `shift()` · [Collection](reference/writing.md#shift)
- `shuffle()` · [Collection](reference/slicing.md#shuffle)
- `skip()` · [Collection](reference/slicing.md#skip) · [LazyCollection](reference/streams.md#skip)
- `skipUntil()` · [Collection](reference/slicing.md#skipuntil) · [LazyCollection](reference/streams.md#skipuntil)
- `skipWhile()` · [Collection](reference/slicing.md#skipwhile) · [LazyCollection](reference/streams.md#skipwhile)
- `slice()` · [Collection](reference/slicing.md#slice)
- `sliding()` · [Collection](reference/slicing.md#sliding) · [LazyCollection](reference/streams.md#sliding)
- `sole()` · [Collection](reference/finding.md#sole)
- `some()` · [Collection](reference/finding.md#some)
- `sort()` · [Collection](reference/sorting.md#sort)
- `sortBy()` · [Collection](reference/sorting.md#sortby)
- `sortByDesc()` · [Collection](reference/sorting.md#sortbydesc)
- `sortDesc()` · [Collection](reference/sorting.md#sortdesc)
- `sortKeys()` · [Collection](reference/sorting.md#sortkeys)
- `sortKeysDesc()` · [Collection](reference/sorting.md#sortkeysdesc)
- `sortKeysUsing()` · [Collection](reference/sorting.md#sortkeysusing)
- `splice()` · [Collection](reference/writing.md#splice)
- `split()` · [Collection](reference/slicing.md#split)
- `splitIn()` · [Collection](reference/slicing.md#splitin)
- `standardDeviation()` · [Collection](reference/aggregates.md#standarddeviation)
- `sum()` · [Collection](reference/aggregates.md#sum) · [LazyCollection](reference/streams.md#sum)
- `symmetricDiff()` · [Collection](reference/comparisons.md#symmetricdiff)

## T

- `take()` · [Collection](reference/slicing.md#take) · [LazyCollection](reference/streams.md#take)
- `takeUntil()` · [Collection](reference/slicing.md#takeuntil) · [LazyCollection](reference/streams.md#takeuntil)
- `takeWhile()` · [Collection](reference/slicing.md#takewhile) · [LazyCollection](reference/streams.md#takewhile)
- `tap()` · [Collection](reference/pipelines.md#tap)
- `tapEach()` · [LazyCollection](reference/streams.md#tapeach)
- `times()` · [Collection](reference/creation.md#times)
- `toArray()` · [Collection](reference/strings.md#toarray) · [LazyCollection](reference/streams.md#toarray) · [Arrayable](reference/contracts.md#toarray)
- `toBase()` · [Collection](reference/creation.md#tobase)
- `toJson()` · [Collection](reference/strings.md#tojson) · [LazyCollection](reference/streams.md#tojson)
- `toPrettyJson()` · [Collection](reference/strings.md#toprettyjson)
- `toTree()` · [Collection](reference/structure.md#totree)
- `transform()` · [Collection](reference/writing.md#transform)
- `transpose()` · [Collection](reference/structure.md#transpose)

## U

- `undot()` · [Collection](reference/structure.md#undot)
- `union()` · [Collection](reference/combining.md#union)
- `unique()` · [Collection](reference/grouping.md#unique) · [LazyCollection](reference/streams.md#unique)
- `uniqueStrict()` · [Collection](reference/grouping.md#uniquestrict) · [LazyCollection](reference/streams.md#uniquestrict)
- `unless()` · [Collection](reference/conditions.md#unless)
- `unlessEmpty()` · [Collection](reference/conditions.md#unlessempty)
- `unlessNotEmpty()` · [Collection](reference/conditions.md#unlessnotempty)
- `unshift()` · [Collection](reference/writing.md#unshift)
- `unwrap()` · [Collection](reference/creation.md#unwrap)
- `unzip()` · [Collection](reference/combining.md#unzip)

## V

- `value()` · [Collection](reference/finding.md#value)
- `values()` · [Collection](reference/reading.md#values) · [LazyCollection](reference/streams.md#values)

## W

- `when()` · [Collection](reference/conditions.md#when)
- `whenEmpty()` · [Collection](reference/conditions.md#whenempty)
- `whenNotEmpty()` · [Collection](reference/conditions.md#whennotempty)
- `where()` · [Collection](reference/filtering.md#where) · [LazyCollection](reference/streams.md#where)
- `whereBetween()` · [Collection](reference/filtering.md#wherebetween)
- `whereContains()` · [Collection](reference/filtering.md#wherecontains)
- `whereEndsWith()` · [Collection](reference/filtering.md#whereendswith)
- `whereHas()` · [Collection](reference/filtering.md#wherehas) · [LazyCollection](reference/streams.md#wherehas)
- `whereIn()` · [Collection](reference/filtering.md#wherein) · [LazyCollection](reference/streams.md#wherein)
- `whereInstanceOf()` · [Collection](reference/filtering.md#whereinstanceof)
- `whereInStrict()` · [Collection](reference/filtering.md#whereinstrict) · [LazyCollection](reference/streams.md#whereinstrict)
- `whereMatches()` · [Collection](reference/filtering.md#wherematches)
- `whereMissing()` · [Collection](reference/filtering.md#wheremissing) · [LazyCollection](reference/streams.md#wheremissing)
- `whereNotBetween()` · [Collection](reference/filtering.md#wherenotbetween)
- `whereNotIn()` · [Collection](reference/filtering.md#wherenotin) · [LazyCollection](reference/streams.md#wherenotin)
- `whereNotInStrict()` · [Collection](reference/filtering.md#wherenotinstrict) · [LazyCollection](reference/streams.md#wherenotinstrict)
- `whereNotNull()` · [Collection](reference/filtering.md#wherenotnull) · [LazyCollection](reference/streams.md#wherenotnull)
- `whereNull()` · [Collection](reference/filtering.md#wherenull) · [LazyCollection](reference/streams.md#wherenull)
- `wherePresent()` · [Collection](reference/filtering.md#wherepresent) · [LazyCollection](reference/streams.md#wherepresent)
- `whereStartsWith()` · [Collection](reference/filtering.md#wherestartswith)
- `whereStrict()` · [Collection](reference/filtering.md#wherestrict) · [LazyCollection](reference/streams.md#wherestrict)
- `wildcard()` · [Path](reference/selectors.md#wildcard)
- `wrap()` · [Collection](reference/creation.md#wrap)

## Z

- `zip()` · [Collection](reference/combining.md#zip)
