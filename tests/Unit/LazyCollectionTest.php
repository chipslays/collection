<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\Exceptions\ItemNotFoundException;
use Collection\LazyCollection;
use Collection\Path;

test('factory opens only on demand and take closes without reading beyond the limit', function () {
    $opened = $reads = $closed = 0;
    $source = LazyCollection::make(function () use (&$opened, &$reads, &$closed) {
        $opened++;
        try {
            for ($i = 1; ; $i++) {
                $reads++;
                if ($i > 10) {
                    throw new LogicException('read too far');
                }
                yield $i;
            }
        } finally {
            $closed++;
        }
    });
    $pipeline = $source->filter(fn ($n) => $n % 2 === 0)->map(fn ($n) => $n * 2)->take(5);
    expect($pipeline->take(0)->all())->toBe([]);
    expect($opened)->toBe(0);
    expect($pipeline->values()->all())->toBe([4, 8, 12, 16, 20]);
    expect([$opened, $reads, $closed])->toBe([1, 10, 1]);
    expect($pipeline->first())->toBe(4);
    expect([$opened, $reads, $closed])->toBe([2, 12, 2]);
    expect($pipeline->count())->toBe(5);
    expect([$opened, $reads, $closed])->toBe([3, 22, 3]);
});

test('direct generators are one-shot and an unused take zero leaves them intact', function () {
    $source = LazyCollection::make((function () {
        yield 'a' => null;
        yield 'b' => 3;
    })());
    expect($source->take(0)->all())->toBe([]);
    expect($source->firstOrFail())->toBeNull();
    expect(fn () => $source->all())->toThrow(LogicException::class, 'already consumed');
    expect(fn () => LazyCollection::make(fn () => 42)->first())->toThrow(UnexpectedValueException::class);
});

test('remember replays duplicate keys for interleaved readers without prefetch', function () {
    $reads = 0;
    $cached = LazyCollection::make((function () use (&$reads) {
        foreach ([null, 'b', 'c'] as $value) {
            $reads++;
            yield 0 => $value;
        }
    })())->remember();
    $a = $cached->getIterator();
    $b = $cached->getIterator();
    expect($reads)->toBe(0);
    expect($a->current())->toBeNull();
    expect($reads)->toBe(1);
    expect($b->current())->toBeNull();
    $b->next();
    expect($b->current())->toBe('b');
    expect($reads)->toBe(2);
    expect($cached->take(2)->values()->all())->toBe([null, 'b']);
    expect($reads)->toBe(2);
    expect($cached->values()->all())->toBe([null, 'b', 'c']);
    $a->next();
    expect($a->current())->toBe('b');
    expect($cached->all())->toBe([0 => 'c']);
    expect($cached->keys()->all())->toBe([0, 0, 0]);
    expect($reads)->toBe(3);
});

test('remember replays a failure at the same position', function () {
    $rows = LazyCollection::make(function () {
        yield 1;
        throw new RuntimeException('next record');
    })->remember();
    expect($rows->take(1)->all())->toBe([1]);
    expect(fn () => $rows->all())->toThrow(RuntimeException::class, 'next record');
    expect($rows->first())->toBe(1);
    expect(fn () => $rows->all())->toThrow(RuntimeException::class, 'next record');
});

test('lazy operators match eager path predicates and preserve custom syntax', function () {
    $c = Collection::make([
        'a' => ['x' => ['id' => 1, 'name' => ' Ada ']],
        'b' => ['x' => ['id' => '1', 'name' => ' Bob ']],
        'c' => ['x' => ['id' => 3, 'name' => ' Eve ']],
    ], '#', '/');
    $l = $c->lazy();
    $c->push(['x' => ['id' => 4]]);
    expect($l->where('x/id', 1)->keys()->all())->toBe(['a', 'b']);
    expect($l->filter('x/id', 1)->keys()->all())->toBe(['a']);
    expect($l->whereStrict('x/id', '1')->keys()->all())->toBe(['b']);
    expect($l->reject('x/id', 1)->keys()->all())->toBe(['b', 'c']);
    expect($l->pluck('x/name', 'x/id')->all())->toBe([1 => ' Bob ', 3 => ' Eve ']);
    expect($l->keyBy('x/id')->count())->toBe(3);
    expect($l->firstWhere('x/id', '>', 1))->toBe($c->get('c'));
    expect($l->mapPath(Path::parse('x.name'), 'trim')->collect()->get('a/x/name'))->toBe('Ada');
    expect($l->mapPath('x/name', 'trim')->remap(['id' => 'x/id', 'name' => 'x/name'])->cast('id', 'strict_int')->all())
        ->toBe($c->take(3)->mapPath('x/name', 'trim')->remap(['id' => 'x/id', 'name' => 'x/name'])->cast('id', 'strict_int')->all());
    expect($l->cast(Path::of('x', 'id'), 'strict_int')->sum('x/id'))->toBe(5);
    expect($l->collect()->delimiter)->toBe('/');
    expect($l->collect()->wildcard)->toBe('#');
});

test('lazy strict errors occur only when an offending row is consumed', function () {
    $lazy = LazyCollection::make(['ok' => ['meta' => ['id' => '42']], 'bad' => []])
        ->remapStrict(['id' => Path::parse('meta.id')])->cast(['id' => 'strict_int']);
    expect($lazy->take(1)->all())->toBe(['ok' => ['id' => 42]]);
    expect(fn () => $lazy->all())->toThrow(ItemNotFoundException::class, '[bad]');
});

test('lazy chunks are bounded collections with independent final partial chunks', function () {
    $rows = LazyCollection::range(1, 7)->skip(1);
    expect($rows->chunk(4)->toArray())->toBe([[1 => 2, 2 => 3, 3 => 4, 4 => 5], [5 => 6, 6 => 7]]);
    expect($rows->chunk(4, false)->toArray())->toBe([[2, 3, 4, 5], [6, 7]]);
    expect($rows->sliding(3, 2)->toArray())->toBe([[2, 3, 4], [4, 5, 6]]);
    expect($rows->sliding(2, 4)->toArray())->toBe([[2, 3], [6, 7]]);
    $duplicates = LazyCollection::make(function () {
        yield 0 => 'a';
        yield 0 => 'b';
    });
    expect(fn () => $duplicates->chunk(2)->all())->toThrow(InvalidArgumentException::class);
    expect($duplicates->chunk(2, false)->toArray())->toBe([['a', 'b']]);
    expect($rows->chunk(3)->collapse()->all())->toBe([2, 3, 4, 5, 6, 7]);
    expect($rows->flatMap(fn ($n) => [$n, -$n])->take(4)->all())->toBe([2, -2, 3, -3]);
});

test('short-circuit and aggregate operations consume only required rows', function () {
    $seen = [];
    $source = LazyCollection::range(1, 1000000000)->tapEach(function ($v) use (&$seen) {
        $seen[] = $v;
    });
    expect($source->contains(3))->toBeTrue();
    expect($source->every(fn ($v) => $v < 2))->toBeFalse();
    $source->each(fn ($v) => $v !== 2);
    expect($seen)->toBe([1, 2, 3, 1, 2, 1, 2]);
    expect($source->skipWhile(fn ($v) => $v < 3)->takeWhile(fn ($v) => $v < 6)->values()->all())->toBe([3, 4, 5]);
    expect($source->take(10)->reduce(fn ($sum, $v, $k) => $sum + $v - $k, 0))->toBe(10);
    $rows = LazyCollection::make([1, null, 2, 3]);
    expect($rows->avg())->toEqual(2);
    expect($rows->whereNull()->all())->toBe([1 => null]);
    expect($rows->whereNotNull()->sum())->toBe(6);
    expect(LazyCollection::make()->avg())->toBeNull();
    expect(LazyCollection::make()->first(default: fn () => 3))->toBe(3);
    expect(fn () => LazyCollection::make()->firstOrFail())->toThrow(ItemNotFoundException::class);
    expect(LazyCollection::make(['a', 'a', 'A'])->map('strtoupper')->unique()->all())->toBe(['A']);
    expect(LazyCollection::make([1, 1, '1'])->uniqueStrict()->all())->toBe([0 => 1, 2 => '1']);
});

test('lazy membership builds a reusable lookup only on demand', function () {
    $reads = 0;
    $lookup = (function () use (&$reads) {
        $reads++;
        yield 0 => 1;
        yield 0 => 2;
    })();
    $rows = LazyCollection::make([['id' => 1], ['id' => '1'], ['id' => 2], ['id' => null], []]);
    $filtered = $rows->whereInStrict('id', $lookup);
    expect($filtered->take(0)->all())->toBe([]);
    expect($reads)->toBe(0);
    expect($filtered->keys()->all())->toBe([0, 2]);
    expect($filtered->keys()->all())->toBe([0, 2]);
    expect($reads)->toBe(1);
    expect($rows->whereNotInStrict('id', [1, 2])->keys()->all())->toBe([1, 3, 4]);
    expect($rows->whereNotIn('id', [1, 2])->keys()->all())->toBe([3, 4]);
    expect($rows->wherePresent('id')->keys()->all())->toBe([0, 1, 2, 3]);
    expect($rows->whereMissing(Path::of('id'))->keys()->all())->toBe([4]);
});

test('lazy child queries preserve every record from generator pages and stop at the first qualifying parent', function () {
    $rows = LazyCollection::make(function () {
        yield ['children' => []];
        yield ['children' => (function () {
            yield 0 => ['ok' => true];
            yield 0 => ['ok' => false];
        })()];
        throw new LogicException('read too far');
    });
    expect($rows->whereHas('children', fn ($children) => $children->where('ok'))->keys()->first())->toBe(1);
    expect($rows->whereHas('children', 'ok', true)->keys()->first())->toBe(1);

    $values = LazyCollection::make([0, '', false, null, 2])->filterMap(fn ($v) => $v)->values();
    expect($values->toJson())->toBe('[0,"",2]');
    expect(json_encode($values))->toBe($values->toJson());
});

test('lazy boundaries and extrema operate in source order without sorting', function () {
    $range = LazyCollection::range(1, 50);
    expect($range->skipUntil(2)->takeUntil(5)->values()->all())->toBe([2, 3, 4]);
    expect($range->takeWhile(1)->all())->toBe([1]);
    expect($range->last(fn ($n) => $n % 3 === 0))->toBe(48);
    $rows = LazyCollection::make([['id' => 4], ['id' => 2], ['id' => null]]);
    expect($rows->min('id'))->toBe(2);
    expect($rows->max('id'))->toBe(4);
    expect($rows->pluck('id')->last(default: 99))->toBeNull();
    expect(LazyCollection::make()->max())->toBeNull();
});

test('range handles descending steps and integer limits and validates sizes', function () {
    expect(LazyCollection::range(7, 1, 2)->all())->toBe([7, 5, 3, 1]);
    expect(LazyCollection::range(PHP_INT_MAX - 1, PHP_INT_MAX)->all())->toBe([PHP_INT_MAX - 1, PHP_INT_MAX]);
    expect(LazyCollection::range(PHP_INT_MIN + 1, PHP_INT_MIN)->all())->toBe([PHP_INT_MIN + 1, PHP_INT_MIN]);
    $rows = LazyCollection::make();
    expect(fn () => LazyCollection::range(0, 1, 0))->toThrow(InvalidArgumentException::class);
    expect(fn () => $rows->chunk(0))->toThrow(InvalidArgumentException::class);
    expect(fn () => $rows->sliding(1, 0))->toThrow(InvalidArgumentException::class);
    expect(fn () => $rows->take(-1))->toThrow(InvalidArgumentException::class);
    expect(fn () => $rows->skip(-1))->toThrow(InvalidArgumentException::class);
});
