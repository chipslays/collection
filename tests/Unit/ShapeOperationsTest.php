<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\LazyCollection;
use Collection\Path;

test('compact removes only nulls and keeps keys at the chosen depth', function () {
    $items = [null, 0, '0', false, '', [], [null, false], 'x' => ['a' => null]];
    $c = collection($items);
    $top = $items;
    unset($top[0]);
    $deep = $top;
    $deep[6] = [1 => false];
    $deep['x'] = [];
    foreach ([$c, $c->lazy()] as $source) {
        expect($source->compact()->all())->toBe($top);
        expect($source->compactRecursive()->all())->toBe($deep);
    }
    expect($c->all())->toBe($items);
});

test('recursive operations preserve nested collections and shared branches without mutating them', function () {
    $child = Collection::make(['cfg' => ['a' => null]], '#', '/');
    $shared = ['x' => null];
    $c = Collection::make(['a' => &$shared, 'b' => &$shared, 'child' => $child], '%', ':');
    $defaults = ['a' => ['y' => 1], 'b' => ['y' => 2], 'child' => collection(['cfg' => ['a' => 9, 'b' => 3]])];
    foreach ([$c, $c->lazy()] as $source) {
        $clean = $source->compactRecursive()->all();
        expect($clean['child'])->toBeInstanceOf(Collection::class);
        expect($clean['child']->get('cfg'))->toBe([]);
        expect($clean['a'])->toBe([]);
        $filled = $source->defaultsRecursive($defaults);
        expect($filled->delimiter)->toBe(':');
        expect($filled->all()['a'])->toBe(['x' => null, 'y' => 1]);
        expect($filled->all()['b'])->toBe(['x' => null, 'y' => 2]);
        expect($filled->all()['child']->get('cfg/b'))->toBe(3);
        expect($filled->all()['child']->get('cfg/a'))->toBeNull();
    }
    expect($shared)->toBe(['x' => null]);
    expect($child->all())->toBe(['cfg' => ['a' => null]]);
});

test('defaults use literal keys, keep explicit values and append missing keys in order', function () {
    $items = ['db' => ['port' => null], 'flag' => false, 'x' => null, 2 => 'two', 'v' => 0];
    $defaults = ['db' => ['host' => 'localhost', 'port' => 123], 'flag' => true, 'x' => ['a' => 1], 0 => 'zero', 2 => 'other', 'db.host' => 'literal', 'v' => 5];
    $top = $items + $defaults;
    $deep = $top;
    $deep['db']['host'] = 'localhost';
    foreach ([collection($items), LazyCollection::make($items)] as $source) {
        expect($source->defaults(new ArrayIterator($defaults))->all())->toBe($top);
        expect($source->defaultsRecursive(collection($defaults))->all())->toBe($deep);
        expect($source->all())->toBe($items);
    }
});

test('lazy defaults snapshot only the fallback and do not exhaust the source', function () {
    $opened = 0;
    $defaults = (function () use (&$opened) {
        $opened++;
        yield 'a' => ['b' => 3];
        yield 'c' => 4;
    })();
    $rows = LazyCollection::make(function () {
        yield 'a' => [];
        yield 'a' => ['b' => 1];
    })->defaultsRecursive($defaults);
    expect($rows->take(0)->all())->toBe([]);
    expect($opened)->toBe(0);
    expect($rows->take(1)->all())->toBe(['a' => ['b' => 3]]);
    expect($rows->values()->all())->toBe([['b' => 3], ['b' => 1], 4]);
    expect($opened)->toBe(1);
    expect(LazyCollection::range(1, 1000000000)->defaults([2 => 'ignored'])->take(2)->all())->toBe([1, 2]);
});

test('recursive operations reject cycles on the branch being traversed', function () {
    $loop = [];
    $loop['self'] = &$loop;
    expect(fn () => collection($loop)->compactRecursive())->toThrow(InvalidArgumentException::class);
    expect(fn () => collection($loop)->defaultsRecursive($loop))->toThrow(InvalidArgumentException::class);
    $c = collection();
    $c->set('self', $c);
    expect(fn () => $c->lazy()->compactRecursive()->all())->toThrow(InvalidArgumentException::class);
});

test('expand creates independent rows from nested arrays, collections and objects', function () {
    $details = (object) ['items' => collection(['x' => 'tea', 'y' => 'coffee'])];
    $data = Collection::make(['a' => ['id' => 1, 'details' => $details], 'b' => ['id' => 2, 'details' => ['items' => [null, false]]]], '#', '/');
    foreach ([$data, $data->lazy()] as $source) {
        $rows = $source->expand('details/items');
        expect($rows->keys()->all())->toBe([0, 1, 2, 3]);
        expect($rows->pluck('id')->all())->toBe([1, 1, 2, 2]);
        expect($rows->pluck('details/items')->all())->toBe(['tea', 'coffee', null, false]);
        $copies = $rows->all();
        expect($copies[0]['details'])->not->toBe($copies[1]['details']);
        expect($details->items->count())->toBe(2);
    }
});

test('expand distinguishes empty collections from invalid fields and literal wildcard keys', function () {
    $empty = [['v' => []], [], ['v' => null]];
    foreach ([collection($empty), LazyCollection::make($empty)] as $rows) {
        expect($rows->expand('v')->all())->toBe([]);
        expect($rows->expand('v', preserveEmpty: true)->all())->toBe($empty);
        expect(fn () => $rows->expand('*.v'))->toThrow(InvalidArgumentException::class);
    }
    expect(collection([['a.b' => ['*' => [1, 2]]]])->expand(Path::of('a.b', '*'))->all())
        ->toBe([['a.b' => ['*' => 1]], ['a.b' => ['*' => 2]]]);
    expect(collection([[1, 2], [3]])->expand(Path::of())->all())->toBe([1, 2, 3]);
    expect(fn () => collection(['bad' => ['v' => 0]])->expand('v'))->toThrow(InvalidArgumentException::class, '[bad]');
});

test('lazy expand streams children and stops without advancing either iterator', function () {
    $rows = LazyCollection::make(function () {
        yield ['v' => (function () {
            yield 0 => 1;
            yield 0 => 2;
            throw new LogicException('read too many children');
        })()];
        throw new LogicException('read too many parents');
    });
    expect($rows->expand('v')->take(2)->all())->toBe([['v' => 1], ['v' => 2]]);
});
