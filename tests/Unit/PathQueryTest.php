<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\Path;
use Random\Engine\Mt19937;
use Random\Randomizer;

test('Path selects one literal field for pluck, sortBy and groupBy', function () {
    $c = Collection::make([
        'a' => ['meta' => ['sort.rank' => 2, 'sort' => ['rank' => 1]]],
        'b' => ['meta' => ['sort.rank' => 1, 'sort' => ['rank' => 2]]],
    ]);
    $rank = Path::of('meta', 'sort.rank');

    expect($c->pluck($rank)->all())->toBe([2, 1]);
    expect($c->sortBy($rank)->keys()->all())->toBe(['b', 'a']);
    expect($c->sortBy('meta.sort.rank')->keys()->all())->toBe(['a', 'b']);
    expect($c->groupBy($rank, preserveKeys: true)->get(2)->keys()->all())->toBe(['a']);
    expect($c->groupBy($rank, preserveKeys: true)->get(1)->keys()->all())->toBe(['b']);
});

test('matchPaths returns reusable paths and keeps nulls and original keys', function () {
    $c = Collection::make([
        'users.0.email' => 'literal',
        'users' => [
            ['email' => null],
            ['email' => 'keep'],
            ['name' => 'missing'],
        ],
    ]);
    $matches = $c->matchPaths('**.**.email');

    expect($matches->map(fn (array $match) => $match['path']->segments())->all())->toBe([
        ['users', 0, 'email'],
        ['users', 1, 'email'],
    ]);
    expect($matches->map(fn (array $match) => $c->get($match['path'], 'missing'))->all())->toBe([null, 'keep']);
    expect($matches->map(fn (array $match) => $match['value'])->all())->toBe([null, 'keep']);

    $matches->filter(fn (array $match) => $match['value'] === null)
        ->each(fn (array $match) => $c->forget($match['path']));

    expect($c->has(Path::of('users', 0, 'email')))->toBeFalse();
    expect($c->get('users.0.email'))->toBe('literal');
    expect($c->matchPaths('users.0.email')->first()['path']->segments())->toBe(['users.0.email']);
    expect($c->matchPaths('**.missing')->all())->toBe([]);

    $root = $c->matchPaths('**')->first();
    expect($root['path']->segments())->toBe([]);
    expect($root['value'])->toBe($c->all());
});

function queryData(): Collection
{
    return Collection::make([
        'users' => [
            ['email' => 'a@x', 'profile' => ['email' => 'alice@home']],
            ['email' => 'b@x'],
            ['email' => 'c@x'],
        ],
        'owner' => ['email' => 'owner@x'],
    ]);
}

test('brackets in plain keys are literal and can be escaped', function () {
    $c = Collection::make(['a' => ['b[1]' => 2, '[?]' => ['name' => 'before']]]);

    expect($c->get('a.b[1]'))->toBe(2);
    expect($c->get('a.[?].name'))->toBe('before');
    expect($c->get('a.\[?].name'))->toBe('before');
    expect($c->set('a.[?].name', 'after')->get('a.[?].name'))->toBe('after');
    expect($c->forget('a.[?]')->all())->toBe(['a' => ['b[1]' => 2]]);
});

// =============================================================================
// Recursive descent
// =============================================================================

test('** finds a key at any depth, keyed by full path', function () {
    expect(queryData()->get('**.email'))->toBe([
        'users.0.email' => 'a@x',
        'users.0.profile.email' => 'alice@home',
        'users.1.email' => 'b@x',
        'users.2.email' => 'c@x',
        'owner.email' => 'owner@x',
    ]);
});

test('** result keys are escaped paths that read back with get()', function () {
    $c = Collection::make(['hosts' => ['example.com' => ['ip' => '1.1.1.1']]]);
    $hits = $c->get('**.ip');

    expect(array_keys($hits))->toBe(['hosts.example\.com.ip']);
    expect($c->get(array_key_first($hits)))->toBe('1.1.1.1');
});

test('** paths include literal prefixes and actual keys from named wildcards', function () {
    $c = Collection::make(['groups' => ['a' => ['id' => 10, 'branch' => ['field[?]' => ['value' => 7]]]]]);
    $path = 'groups.a.branch.field[?].value';

    expect($c->get('groups.a.branch.**.value'))->toBe([$path => 7]);
    expect($c->get('groups.*[id].branch.**.value'))->toBe([10 => [$path => 7]]);
    expect($c->get($path))->toBe(7);
});

test('** emits reusable paths even when an exact key shadows a result', function () {
    $c = Collection::make([
        'a.b' => 1,
        'a' => ['b' => 2],
        'a\.b' => 3,
        '\@/a/b' => 4,
        '' => 5,
    ]);

    expect($c->get('**.b'))->toBe(['\@/a/b' => 2]);
    expect($c->get('a.b'))->toBe(1);

    foreach ($c->get('**') as $path => $value) {
        expect($c->get($path))->toBe($value);
    }

    $c->set('\@/a/b', 6);
    expect($c->get('a.b'))->toBe(1);
    expect($c->pull('\@/a/b'))->toBe(6);
    expect($c->has('\@/a/b'))->toBeFalse();
    expect($c->get('\@/%5C%40%2Fa%2Fb'))->toBe(4);
});

test('generated path keys round-trip with a fixed seed', function () {
    $random = new Randomizer(new Mt19937(1080));
    $keys = [
        '', 'a', 'b', '.', 'a.b', 'a\.b', ':', 'a:', ':b', '/', 'a/b', '\@',
        '\@/a/b', '*', '**', '*[a]', '0', '01', '[', '[[', 'a@/', "\0", 'λ',
    ];

    foreach (['.', '::', '->', 'aa', '@/', '['] as $delimiter) {
        for ($case = 0; $case < 180; $case++) {
            $items = [];

            for ($value = 0; $value < 10; $value++) {
                $key = $keys[$random->getInt(0, count($keys) - 1)];
                $child = $keys[$random->getInt(0, count($keys) - 1)];
                $items[$key] = $value % 2 ? $value : [$child => $value];
            }

            $wildcard = array_key_exists('**', $items) ? '#' : '*';
            $c = new Collection($items, wildcard: $wildcard, delimiter: $delimiter);
            $context = "Delimiter {$delimiter}, case {$case}";

            expect($c->dot()->undot()->all())->toBe($items, $context);

            $matches = $c->get($wildcard.$wildcard);
            $readBack = [];

            foreach ($matches as $path => $match) {
                $readBack[$path] = $c->get($path);
            }

            expect($matches)->toHaveKey('\@');
            expect($readBack)->toBe($matches, $context);
        }
    }
});

test('value and find read generators once and preserve null and wildcard keys', function () {
    $nodes = static function () {
        yield 'named' => ['value' => null];
    };
    $c = Collection::make([['nodes' => []], ['nodes' => $nodes()]]);
    expect($c->value('nodes.*.value', 'default'))->toBe(['named' => null]);

    $c = Collection::make([['id' => 42, 'nodes' => $nodes()]]);
    expect($c->find('nodes.*.value', ['named' => null])['id'])->toBe(42);
});

test('a single read reuses a generator shared by multiple branches', function () {
    $nodes = (static function () {
        yield ['value' => 1];
    })();
    $rows = Collection::make([['groups' => ['a' => ['nodes' => $nodes], 'b' => ['nodes' => $nodes]]]]);

    expect($rows->value('groups.*.nodes.*.value'))->toBe(['a' => [1], 'b' => [1]]);
});

test('** works in has, set, forget, only and mapPath', function () {
    $data = queryData();

    expect($data->has('**.profile.email'))->toBeTrue();
    expect($data->has('**.nope'))->toBeFalse();
    expect(array_unique($data->copy()->set('**.email', '***')->get('**.email')))->toBe(['users.0.email' => '***']);
    expect($data->copy()->forget('**.email')->has('**.email'))->toBeFalse();
    expect($data->only('**.profile')->all())->toBe(['users' => [['profile' => ['email' => 'alice@home']]]]);
    expect($data->mapPath('**.email', strtoupper(...))->get('owner.email'))->toBe('OWNER@X');
});

test('** only overwrites existing paths', function () {
    $c = Collection::make(['a' => ['x' => 1], 'b' => []]);
    expect($c->set('**.x', 2)->all())->toBe(['a' => ['x' => 2], 'b' => []]);
});

test('** replaces an overlapping parent without recreating descendants', function () {
    $c = Collection::make(['x' => ['x' => 1], 'branch' => ['x' => 2]]);
    expect($c->set('**.x', 0)->all())->toBe(['x' => 0, 'branch' => ['x' => 0]]);
    expect($c->set('missing.**.x', 3)->all())->toBe(['x' => 0, 'branch' => ['x' => 0]]);
    expect($c->set('x.**', 'nested')->get('x'))->toBe('nested');
});

test('** root replacement requires an array and honors overwrite false', function () {
    $c = Collection::make(['old' => 1]);

    expect(fn () => $c->set('**', 0))->toThrow(InvalidArgumentException::class);
    expect($c->all())->toBe(['old' => 1]);
    expect($c->set('**', ['new' => 2], overwrite: false)->all())->toBe(['old' => 1]);
    expect($c->set('**', ['new' => 2])->all())->toBe(['new' => 2]);
});

test('a literal top-level descent key can still be set to a scalar', function () {
    $c = Collection::make(['**' => 1, 'other' => 2]);
    expect($c->set('**', 3)->all())->toBe(['**' => 3, 'other' => 2]);
});

test('** goes through objects and stops on cycles', function () {
    $node = new stdClass;
    $node->name = 'root';
    $node->self = $node;

    expect(Collection::make(['n' => $node])->get('**.name'))->toBe(['n.name' => 'root']);
});

test('** follows separate paths to the same object', function () {
    $node = (object) ['value' => 1];
    $c = Collection::make(['first' => $node, 'second' => $node]);

    expect($c->get('**.value'))->toBe(['first.value' => 1, 'second.value' => 1]);
    expect($c->except('**.value')->has('**.value'))->toBeFalse();
    expect($node->value)->toBe(1);
});

test('** with a custom wildcard', function () {
    $c = new Collection(['a' => ['b' => ['id' => 1]]], '#');
    expect($c->get('##.id'))->toBe(['a.b.id' => 1]);
});

// =============================================================================
// Fast paths keep exact semantics
// =============================================================================

test('fast paths fall back correctly for objects and collections', function () {
    $c = Collection::make([
        ['user' => ['name' => 'array']],
        ['user' => (object) ['name' => 'object']],
        ['user' => Collection::make(['name' => 'collection'])],
        (object) ['user' => ['name' => 'object item']],
        ['user' => null],
        'scalar',
    ]);

    expect($c->pluck('user.name')->all())->toBe(['array', 'object', 'collection', 'object item', null, null]);
    expect($c->get('*.user.name'))->toBe(['array', 'object', 'collection', 'object item']);
    expect($c->where('user.name', 'object')->keys()->all())->toBe([1]);
    expect($c->groupBy('user.name')->keys()->all())->toBe(['array', 'object', 'collection', 'object item', '']);
});

test('fast paths do not index strings by numeric keys', function () {
    $c = Collection::make([['code' => 'abc'], ['code' => ['x', 'y']]]);
    expect($c->pluck('code.0')->all())->toBe([null, 'x']);
    expect($c->get('*.code.0'))->toBe([1 => 'x']);
});

test('fast paths respect escaped segments inside nested collections', function () {
    $c = Collection::make([['hosts' => Collection::make(['a.b' => 1, 'a' => ['b' => 2]])]]);
    expect($c->pluck('hosts.a\.b')->all())->toBe([1]);
    expect($c->pluck('hosts.a.b')->all())->toBe([2]);
});

test('fast paths do not parse segments in nested collections', function () {
    $nestedPath = new Collection(['a' => ['b' => 7]], delimiter: '/');
    $literalKey = new Collection(['a/b' => 8], delimiter: '/');
    $c = Collection::make([
        ['box' => $nestedPath, 'meta' => ['box' => $nestedPath]],
        ['box' => $literalKey, 'meta' => ['box' => $literalKey]],
    ]);

    expect($c->pluck('box.a/b')->all())->toBe([null, 8]);
    expect($c->pluck('meta.box.a/b')->all())->toBe([null, 8]);
    expect($c->get('*.box.a/b'))->toBe([1 => 8]);
});

test('fast paths keep null values distinct from missing in get()', function () {
    $c = Collection::make([['a' => null], ['b' => 1]]);
    expect($c->get('*.a'))->toBe([0 => null]);
});

test('where() compares objects with Laravel rules on the fast path', function () {
    $c = Collection::make([['v' => new ArrayObject], ['v' => 'x']]);
    expect($c->where('v', '!=', 'x')->keys()->all())->toBe([0]);
    expect($c->where('v', 'x')->keys()->all())->toBe([1]);
});

test('unique() matches in_array semantics for retrieved values', function () {
    expect(Collection::make([1, '1', 1.0, '01', 'a', 'A'])->unique(fn ($v) => $v)->all())->toBe([0 => 1, 4 => 'a', 5 => 'A']);
    expect(Collection::make([1, '1', 1.0, 'a', 'a', null, null])->unique(strict: true)->all())->toBe([0 => 1, 1 => '1', 2 => 1.0, 3 => 'a', 5 => null]);
    $mixed = Collection::make([['id' => true], ['id' => 1], ['id' => 0], ['id' => false]]);
    expect($mixed->unique('id')->keys()->all())->toBe([0, 2]);
    expect(Collection::make([0.0, -0.0])->uniqueStrict()->keys()->all())->toBe([0]);
});
