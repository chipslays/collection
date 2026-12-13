<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\Exceptions\ItemNotFoundException;
use Collection\Path;

test('path builders isolate literal keys and reuse parsed selectors across dialects', function () {
    $base = Path::of('users');
    $names = $base->wildcard('meta.id')->key('full.name');
    $parsed = Path::parse('users.*[meta.id].full\.name');
    $row = ['meta' => ['id' => 42], 'full.name' => 'Ada', '*' => 1];
    $c = Collection::make(['users' => [$row]], '#', '/');

    expect($base->isLiteral())->toBeTrue();
    expect($names->isLiteral())->toBeFalse();
    expect($base->segments())->toBe(['users']);
    expect($c->get($names))->toBe([42 => 'Ada']);
    expect($c->get($parsed))->toBe($c->get('users/#[meta/id]/full.name'));
    expect($c->get(Path::parse('users/#[meta/id]/full.name', '#', '/')))->toBe([42 => 'Ada']);
    expect($c->get($base->wildcard()->append(Path::of('*'))))->toBe([1]);
    expect($c->get(Path::of()->recursive()->key('id')))->toBe(['users/0/meta/id' => 42]);
    expect($c->get(Path::parse('\@')))->toBe($c->all());
    expect(fn () => Path::parse('a', '#', '#'))->toThrow(InvalidArgumentException::class);
});

test('parsed paths bypass exact-key priority and work in reads writes and reshaping', function () {
    $c = collection(['a.b' => 1, 'a' => ['b' => 2]]);
    expect($c->get('a.b'))->toBe(1);
    expect($c->get(Path::parse('a.b')))->toBe(2);

    $data = collection(['rows' => [['id' => 'a', 'val' => '5'], ['id' => 'b', 'val' => '8']]]);
    $path = Path::of('rows')->wildcard(Path::of('id'))->key('val');
    expect($data->get($path))->toBe(['a' => '5', 'b' => '8']);
    expect($data->has($path))->toBeTrue();
    expect($data->matchPaths($path)->first()['path']->segments())->toBe(['rows', 0, 'val']);
    expect(collection([$data->all()])->cast($path, 'strict_int')->first()['rows'][0]['val'])->toBe(5);
    expect(collection([$data->all()])->remapStrict(['values' => $path])->first()['values'])->toBe(['a' => '5', 'b' => '8']);
    $data->set($path, 4);
    expect($data[$path])->toBe(['a' => 4, 'b' => 4]);
    $data->forget($path);
    expect(fn () => $data->getOrFail($path))->toThrow(ItemNotFoundException::class, 'rows.*[id].val');
    expect(fn () => collection([$data->all()])->remapStrict(['x' => $path]))->toThrow(ItemNotFoundException::class, 'rows.*[id].val');
});

test('getMany shares iterators and keeps null, aliases and independent defaults', function () {
    $g = (function () {
        yield ['id' => 1, 'name' => 'A'];
    })();
    $c = collection(['users' => $g, 'empty' => [], 'a.b' => null, 'a' => ['b' => 3]]);
    $count = 0;
    $result = $c->getMany([
        'users.*.id', 'names' => Path::parse('users.*.name'), 'a.b',
        'nested' => Path::of('a', 'b'), 'empty.*', 'missing',
    ], function () use (&$count) {
        return ++$count;
    });
    expect($result)->toBe(['users.*.id' => [1], 'names' => ['A'], 'a.b' => null, 'nested' => 3, 'empty.*' => [], 'missing' => 1]);
    expect($count)->toBe(1);
    expect(fn () => $c->getMany(['a.b', 'a.b' => 'x']))->toThrow(InvalidArgumentException::class);
});

test('whereHas evaluates child conditions, queries and boolean predicates', function () {
    $parents = Collection::make([
        'a' => ['orders' => [['paid' => true, 'total' => 10], ['paid' => false, 'total' => 99]]],
        'b' => ['orders' => collection([['paid' => true, 'total' => 50]])],
        'c' => ['orders' => []],
        'd' => ['orders' => null],
        'e' => [],
    ], '#', '/');
    expect($parents->whereHas('orders')->keys()->all())->toBe(['a', 'b']);
    expect($parents->whereHas('orders', 'paid', false)->keys()->all())->toBe(['a']);
    expect($parents->whereHas(Path::of('orders'), 'total', '>', 70)->keys()->all())->toBe(['a']);
    expect($parents->whereHas('orders', fn ($orders) => $orders->where('paid')->where('total', '>', 20))->keys()->all())->toBe(['b']);
    expect($parents->whereHas('orders', fn ($orders, $key) => $orders->count() === 2 && $key === 'a')->keys()->all())->toBe(['a']);
    expect(fn () => $parents->whereHas('orders', fn () => 1))->toThrow(InvalidArgumentException::class);
});

test('joins preserve left order, duplicate matches and strict key types', function () {
    $left = collection(['a' => ['id' => 7], 'b' => ['id' => '7'], 'c' => [], 'd' => ['id' => null], 'e' => ['id' => 7]]);
    $right = [['ref' => 7, 'n' => 1], ['ref' => 7, 'n' => 2], ['ref' => null]];
    $joined = $left->leftJoinBy(new ArrayIterator($right), Path::of('id'), 'ref');
    expect($joined->pluck('right.n')->all())->toBe([1, 2, null, null, null, 1, 2]);
    expect($joined->all()[2])->toBe(['left' => ['id' => '7'], 'right' => null]);
    expect($left->semiJoinBy($right, 'id', 'ref')->keys()->all())->toBe(['a', 'e']);
    expect($left->antiJoinBy($right, 'id', 'ref')->keys()->all())->toBe(['b', 'c', 'd']);
    expect($left->antiJoinBy([], 'id')->all())->toBe($left->all());
    expect($left->semiJoinBy(['b' => 1], fn ($v, $k) => $k)->keys()->all())->toBe(['b']);
    expect(fn () => $left->leftJoinBy([['id' => false]], 'id'))->toThrow(InvalidArgumentException::class);
});

test('key mapping and diffs retain nested collections and distinguish absent keys', function () {
    $nested = Collection::make(['X' => ['Y' => true]], '#', '/');
    $data = collection(['A' => $nested, 'B' => [['N' => 1]]]);
    $lower = $data->mapKeysRecursive(fn ($key) => is_string($key) ? strtolower($key) : $key);
    expect($lower->get('a'))->toBeInstanceOf(Collection::class);
    expect($lower->get('a')->get('x/y'))->toBeTrue();
    expect($lower->get('b.0.n'))->toBe(1);
    expect($nested->get('X/Y'))->toBeTrue();
    $c = collection(['a.b' => 1, 'a' => ['b' => null], 'old' => [], 'same' => 2]);
    $diff = $c->diffPaths(['a.b' => '1', 'a' => ['b' => 0], 'new' => null, 'same' => 2]);
    expect($diff['added'])->toBe(['new' => null]);
    expect($diff['removed'])->toBe(['old' => []]);
    expect(array_values($diff['changed']))->toBe([['old' => 1, 'new' => '1'], ['old' => null, 'new' => 0]]);
    foreach ($diff['changed'] as $path => $change) {
        expect($c->getOrFail($path))->toBe($change['old']);
    }
    $loop = [];
    $loop['self'] = &$loop;
    expect(fn () => collection($loop)->mapKeysRecursive(fn ($k) => $k))->toThrow(InvalidArgumentException::class);
    expect(fn () => collection($loop)->diffPaths([]))->toThrow(InvalidArgumentException::class);
});

test('redact masks existing matches without changing original objects or inserting fields', function () {
    $user = (object) ['password' => 'secret', 'name' => 'Ada'];
    $c = collection(['user' => $user, 'tokens' => ['a', 'b'], 'password' => null, 'a.b' => 'x']);
    $masked = $c->redact(['**.password', 'tokens.*', 'missing', Path::of('a.b')], '***');
    expect($masked->get('user.password'))->toBe('***');
    expect($masked->get('password'))->toBe('***');
    expect($masked->get('tokens'))->toBe(['***', '***']);
    expect($masked->get('a.b'))->toBe('***');
    expect($masked->has('missing'))->toBeFalse();
    expect($user->password)->toBe('secret');
    expect(fn () => $c->redact(Path::of()))->toThrow(InvalidArgumentException::class);
});

test('pivot counts sums or aggregates sparse cells in insertion order', function () {
    $c = collection([['r' => 'A', 'c' => 'x', 'v' => 2], ['r' => 'B', 'c' => 'y', 'v' => 5], ['r' => 'A', 'c' => 'x', 'v' => 6]]);
    expect($c->pivot('r', 'c')->all())->toBe(['A' => ['x' => 2], 'B' => ['y' => 1]]);
    expect($c->pivot('r', 'c', 'v')->all())->toBe(['A' => ['x' => 8], 'B' => ['y' => 5]]);
    expect($c->pivot('r', 'c', 'v', fn ($cell) => $cell->max())->get('A.x'))->toBe(6);
});
