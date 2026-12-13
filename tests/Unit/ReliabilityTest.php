<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\Exceptions\ItemNotFoundException;
use Collection\Path;
use Random\Engine\Mt19937;
use Random\Randomizer;

test('membership uses every value even when generator pages restart keys', function () {
    $pages = static function () {
        yield from [7, 9];
        yield from [8];
    };
    $rows = collection([7, 8, 9, '7', 10]);

    expect($rows->whereIn(null, $pages())->all())->toBe([7, 8, 9, '7']);
    expect($rows->whereInStrict(null, $pages())->all())->toBe([7, 8, 9]);
    expect($rows->whereNotIn(null, $pages())->all())->toBe([4 => 10]);
    expect($rows->whereNotInStrict(null, $pages())->all())->toBe([3 => '7', 4 => 10]);
    expect($rows->whereNotInStrict(null, [])->all())->toBe($rows->all());
    expect(collection($pages())->all())->toBe([8, 9]);
});

test('indexed membership agrees with strict PHP comparison', function () {
    $object = new stdClass;
    $values = [...range(1, 200), '0', false, null, -0.0, NAN, INF, [1], $object, 'i:7'];
    $items = [...$values, 0, '7', 7.0, 0.0, true, -INF, [2], new stdClass];
    $rows = collection($items);

    foreach ([range(1, 200), $values] as $set) {
        expect($rows->whereInStrict(null, $set)->keys()->all())
            ->toBe(array_keys(array_filter($items, fn ($v) => in_array($v, $set, true))));
        expect($rows->whereNotInStrict(null, $set)->keys()->all())
            ->toBe(array_keys(array_filter($items, fn ($v) => !in_array($v, $set, true))));
    }
});

test('strict membership matches linear scans across index thresholds and key types', function () {
    $random = new Randomizer(new Mt19937(135));
    $pool = [null, true, false, 0, '0', 0.0, -0.0, 1, '1', 1.0, INF, -INF, NAN, 'i:1', [1], new stdClass, new stdClass];
    $draw = static fn () => $pool[$random->getInt(0, count($pool) - 1)];
    $rows = array_map(fn ($i) => ['user' => ['id' => $draw()]], range(1, 150));

    foreach ([0, 1, 63, 64, 65, 512] as $n) {
        $values = array_map($draw, array_fill(0, $n, null));
        $expected = array_filter($rows, fn ($row) => in_array($row['user']['id'], $values, true));
        expect(collection($rows)->whereInStrict('user.id', $values)->keys()->all())->toBe(array_keys($expected));
        expect(collection($rows)->whereNotInStrict('user.id', $values)->keys()->all())->toBe(array_keys(array_diff_key($rows, $expected)));
    }
});

test('object conversion only invokes public zero-required-argument toArray methods', function () {
    $objects = [
        new class
        {
            public int $id = 1;

            private string $secret = 'hidden';

            private function toArray(): array
            {
                return [];
            }

            public function __call($method, $args)
            {
                throw new LogicException;
            }
        },
        new class
        {
            public int $id = 1;

            protected function toArray(): array
            {
                return [];
            }
        },
        new class
        {
            public int $id = 1;

            public function toArray(bool $flag): array
            {
                return [];
            }
        },
    ];

    foreach ($objects as $object) {
        expect(collection($object)->all())->toBe(['id' => 1]);
    }

    expect(collection(new class
    {
        public function toArray(bool $flag = true): array
        {
            return ['ok' => $flag];
        }
    })->all())->toBe(['ok' => true]);
});

test('getOrFail requires a concrete match and reads one-shot sources once', function () {
    $source = (function () {
        yield ['name' => null];
    })();
    $c = collection(['items' => $source, 'empty' => [], 'a.b' => null, 'a' => ['b' => 1]]);

    expect($c->getOrFail('items.*.name'))->toBe([null]);
    expect($c->getOrFail('a.b'))->toBeNull();
    expect($c->getOrFail(Path::of('a', 'b')))->toBe(1);
    expect($c->getOrFail(Path::of()))->toBe($c->all());
    expect(fn () => $c->getOrFail('empty.*'))->toThrow(ItemNotFoundException::class, 'empty.*');
    expect(fn () => $c->getOrFail(Path::of('missing')))->toThrow(ItemNotFoundException::class, 'missing');
});

test('recursive descent stops at repeated array references on each branch', function () {
    $node = ['name' => 'shared'];
    $node['self'] = &$node;
    $c = collection(['left' => &$node, 'right' => &$node]);
    expect($c->get('**.name'))->toBe(['left.name' => 'shared', 'right.name' => 'shared']);
    expect($c->has('**.missing'))->toBeFalse();
});

test('presence filters preserve item keys and distinguish missing from null', function () {
    $c = Collection::make(['a' => ['x' => [['y' => null]]], 'b' => ['x' => []], 'c' => null], '#', '/');
    expect($c->wherePresent('x/#/y')->keys()->all())->toBe(['a']);
    expect($c->whereMissing('x/#/y')->keys()->all())->toBe(['b', 'c']);
    expect($c->wherePresent(Path::of('x', 0, 'y'))->get('a/x/0'))->toBe(['y' => null]);
    expect($c->wherePresent('##/y')->keys()->all())->toBe(['a']);
    expect($c->whereMissing(['x', 0, 'y'])->keys()->all())->toBe(['b', 'c']);
});

test('presence checks reuse a generator shared between rows', function () {
    $iterator = (function () {
        yield ['value' => null];
    })();
    $rows = collection([['data' => $iterator], ['data' => $iterator]]);
    expect($rows->wherePresent('data.*.value')->count())->toBe(2);
});

test('strict indexing rejects invalid keys and collisions after PHP key conversion', function () {
    $c = collection(['first' => ['id' => 7], 'second' => ['id' => '7']]);
    expect(fn () => $c->keyByOrFail('id'))->toThrow(InvalidArgumentException::class, '[first] and [second]');
    expect($c->keyBy('id')->all())->toBe([7 => ['id' => '7']]);
    expect($c->keyByOrFail(fn ($item, $key) => $key)->all())->toBe($c->all());
    expect($c->take(1)->keyByOrFail(Path::of('id'))->all())->toBe([7 => ['id' => 7]]);
    foreach ([[], ['id' => null], ['id' => false], ['id' => []], ['id' => 1.2]] as $item) {
        expect(fn () => collection(['bad' => $item])->keyByOrFail('id'))->toThrow(InvalidArgumentException::class, '[bad]');
    }
});

test('strict remap detects overlapping targets before invoking callbacks', function () {
    $fail = static fn () => throw new LogicException;
    foreach ([['x' => $fail, 'x.y' => 'b'], ['x.y' => $fail, 'x' => 'b']] as $map) {
        expect(fn () => collection([[]])->remapStrict($map))->toThrow(InvalidArgumentException::class, 'x.y');
    }
    $c = collection([['a' => 1, 'b' => 2]]);
    expect(fn () => $c->remapStrict(['x.y' => 'a', '\@/x/y' => 'b']))->toThrow(InvalidArgumentException::class);
    expect(fn () => Collection::make([], '#', '/')->remapStrict(['x/y' => 'a', 'x' => 'b']))->toThrow(InvalidArgumentException::class);
    expect($c->remapStrict(['x\.y' => 'a', 'x.y' => 'b', 'x.z' => 'a'])->all())
        ->toBe([['x.y' => 1, 'x' => ['y' => 2, 'z' => 1]]]);
    expect($c->remap(['x' => 'a', 'x.y' => 'b'])->all())->toBe([['x' => ['y' => 2]]]);
});

test('strict casters validate inputs without changing permissive casts', function () {
    $values = collection([['ids' => ['+007', '-0', (string) PHP_INT_MIN, PHP_INT_MAX, null], 'flags' => [0, true, 'OFF', 'Yes', 'false']]]);
    expect($values->cast(['ids.*' => 'strict_int', 'flags.*' => 'strict_bool'])->first())
        ->toBe(['ids' => [7, 0, PHP_INT_MIN, PHP_INT_MAX, null], 'flags' => [false, true, false, true, false]]);
    foreach (['', ' 1', '1.2', '1e3', 'oops', PHP_INT_MAX.'0', PHP_INT_MIN.'0', true, 1.0, []] as $input) {
        expect(fn () => collection([['n' => $input]])->cast('n', 'strict_int'))->toThrow(InvalidArgumentException::class);
    }
    foreach (['', ' false', 'unknown', 2, 0.0, []] as $input) {
        expect(fn () => collection([['n' => $input]])->cast('n', 'strict_bool'))->toThrow(InvalidArgumentException::class);
    }
    expect(collection([['n' => 'oops']])->cast('n', 'int')->first())->toBe(['n' => 0]);
});
