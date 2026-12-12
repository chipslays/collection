<?php

declare(strict_types=1);

use Collection\Collection;
use Collection\Contracts\Caster;
use Collection\Exceptions\ItemNotFoundException;
use Collection\Path;

enum CastStatus: string
{
    case Active = 'active';
    case Banned = 'banned';
}

enum CastSize
{
    case S;
    case M;
}

final class CastMoney
{
    public function __construct(public int $cents, public string $currency = 'EUR') {}
}

final class CastMoneyCaster implements Caster
{
    public function __construct(private string $currency) {}

    public function cast(mixed $value, mixed $item, string|int $key): mixed
    {
        return new CastMoney((int) round($value * 100), $this->currency);
    }
}

afterEach(fn () => (fn () => static::$casters = [])->call(Collection::make()));

// =============================================================================
// rename()
// =============================================================================

test('rename() renames a nested key in place, keeping its position', function () {
    $c = Collection::make(['user' => ['mail' => 'a@x', 'name' => 'A']]);
    expect($c->rename('user.mail', 'user.email')->get('user'))->toBe(['email' => 'a@x', 'name' => 'A']);
});

test('rename() moves a value to another branch', function () {
    $c = Collection::make(['user' => ['age' => 3, 'name' => 'A']]);
    expect($c->rename('user.age', 'meta.age')->all())->toBe(['user' => ['name' => 'A'], 'meta' => ['age' => 3]]);
});

test('rename() maps wildcards onto the target', function () {
    $c = Collection::make(['users' => [['mail' => 'a'], ['mail' => 'b']]]);
    expect($c->rename('users.*.mail', 'users.*.email')->all())->toBe(['users' => [['email' => 'a'], ['email' => 'b']]]);
    expect($c->rename('users.*.mail', 'emails.*')->all())->toBe(['users' => [[], []], 'emails' => ['a', 'b']]);
});

test('rename() with **', function () {
    $c = Collection::make(['a' => ['e_mail' => 1, 'b' => ['e_mail' => 2]]]);
    expect($c->rename('**.e_mail', '**.email')->all())->toBe(['a' => ['email' => 1, 'b' => ['email' => 2]]]);
});

test('rename() moves overlapping parents before renaming their children', function () {
    $c = Collection::make(['x' => ['x' => ['x' => 1]], 'keep' => 2]);

    expect($c->rename('**.x', '**.y')->all())->toBe(['y' => ['y' => ['y' => 1]], 'keep' => 2]);
    expect($c->rename('x.**', 'y.**')->all())->toBe(['y' => ['x' => ['x' => 1]], 'keep' => 2]);
    expect($c->get('x.x.x'))->toBe(1);
});

test('renameStrict() rejects an occupied null destination without changing the source', function () {
    $user = (object) ['a' => 1, 'c' => 2, 'd' => null];
    $c = Collection::make(['user' => $user, 'from' => 3, 'to' => null]);

    expect($c->rename('from', 'to')->all())->toBe(['user' => $user, 'to' => 3]);
    expect($c->renameStrict('to', 'to')->all())->toBe($c->all());
    expect(fn () => $c->renameStrict(['user.a' => 'user.b', 'user.c' => 'user.d']))
        ->toThrow(InvalidArgumentException::class);
    expect((array) $user)->toBe(['a' => 1, 'c' => 2, 'd' => null]);
    expect($c->renameStrict('from', 'new')->get('new'))->toBe(3);
});

test('rename() rejects different destinations for one concrete source', function () {
    $c = Collection::make(['node' => ['x' => 1]]);

    expect(fn () => $c->rename('**.**.x', '**.y.**'))->toThrow(InvalidArgumentException::class);
    expect($c->all())->toBe(['node' => ['x' => 1]]);
});

test('renameStrict() detects an exact dotted destination', function () {
    $c = Collection::make(['from' => 1, 'a.b' => null]);

    expect(fn () => $c->renameStrict('from', 'a.b'))->toThrow(InvalidArgumentException::class);
    expect($c->rename('from', 'a.b')->all())->toBe(['a.b' => 1]);
});

test('a failed strict rename leaves referenced source data intact', function () {
    $array = ['a' => 1, 'b' => null];
    $properties = ['a' => 2, 'b' => null];
    $object = new stdClass;
    $object->fields = &$properties;
    $c = Collection::make(['array' => &$array, 'object' => $object]);

    expect(fn () => $c->renameStrict(['array.a' => 'array.z', 'object.fields.a' => 'object.fields.z', 'array.z' => 'array.b']))
        ->toThrow(InvalidArgumentException::class);
    expect($array)->toBe(['a' => 1, 'b' => null]);
    expect($properties)->toBe(['a' => 2, 'b' => null]);
});

test('rename() accepts a map and returns a new collection', function () {
    $c = Collection::make(['id' => 1, 'mail' => 'x']);
    expect($c->rename(['id' => 'uuid', 'mail' => 'email'])->all())->toBe(['uuid' => 1, 'email' => 'x']);
    expect($c->all())->toBe(['id' => 1, 'mail' => 'x']);
});

test('rename() ignores missing sources', function () {
    expect(Collection::make(['a' => 1])->rename('b', 'c')->all())->toBe(['a' => 1]);
});

test('rename() throws when wildcards do not line up', function () {
    $c = Collection::make(['users' => [['mail' => 'a']]]);
    expect(fn () => $c->rename('users.*.mail', 'emails'))->toThrow(InvalidArgumentException::class);
    expect(fn () => $c->rename('users.0.mail', 'x.*'))->toThrow(InvalidArgumentException::class);
});

test('rename() clones objects instead of mutating them', function () {
    $user = (object) ['mail' => 'a'];
    $c = Collection::make(['user' => $user]);

    expect($c->rename('user.mail', 'user.email')->get('user.email'))->toBe('a');
    expect(property_exists($user, 'mail'))->toBeTrue();
});

// =============================================================================
// remap()
// =============================================================================

test('remap() builds a new structure from paths and callbacks', function () {
    $rows = Collection::make([
        'u7' => [
            'user_id' => 7,
            'profile' => ['full_name' => 'Alice'],
            'addresses' => [['city' => 'Berlin']],
            'roles' => [['slug' => 'admin'], ['slug' => 'dev']],
        ],
    ]);

    expect($rows->remap([
        'id' => 'user_id',
        'name' => 'profile.full_name',
        'address.city' => 'addresses.0.city',
        'tags' => 'roles.*.slug',
        'label' => fn ($u, $key) => "{$key}:{$u['user_id']}",
        'missing' => 'nope',
    ])->all())->toBe([
        'u7' => [
            'id' => 7,
            'name' => 'Alice',
            'address' => ['city' => 'Berlin'],
            'tags' => ['admin', 'dev'],
            'label' => 'u7:7',
            'missing' => null,
        ],
    ]);
});

test('remap() treats target paths literally', function () {
    expect(Collection::make([['a' => 1]])->remap(['x.*' => 'a'])->first())->toBe(['x' => ['*' => 1]]);
});

test('remapStrict preserves nulls and reports the missing source and item key', function () {
    $c = Collection::make([
        'u1' => ['profile' => ['phone' => null, 'email.work' => 'a@work']],
        'u2' => ['profile' => ['email.work' => 'b@work']],
    ]);

    expect($c->remapStrict([
        'contact.email' => Path::of('profile', 'email.work'),
        'other' => fn () => null,
    ])->all())->toBe([
        'u1' => ['contact' => ['email' => 'a@work'], 'other' => null],
        'u2' => ['contact' => ['email' => 'b@work'], 'other' => null],
    ]);
    expect($c->take(1)->remapStrict(['phone' => 'profile.phone'])->all())->toBe(['u1' => ['phone' => null]]);
    expect($c->remap(['phone' => 'profile.phone'])->pluck('phone')->all())->toBe([null, null]);
    expect(fn () => $c->remapStrict(['phone' => 'profile.phone']))->toThrow(
        ItemNotFoundException::class,
        'Missing remap source [profile.phone] for item [u2] (target [phone]).',
    );
});

test('remapStrict can read several wildcard sources from the same iterator', function () {
    $entries = (function () {
        yield 'a' => ['code' => null, 'active' => true];
        yield 'b' => ['code' => 'B'];
    })();

    expect(Collection::make([['entries' => $entries]])->remapStrict([
        'codes' => 'entries.*.code',
        'active' => 'entries.*.active',
    ])->first())->toBe([
        'codes' => ['a' => null, 'b' => 'B'],
        'active' => ['a' => true],
    ]);
    expect(fn () => Collection::make([['entries' => []]])->remapStrict(['codes' => 'entries.*.code']))
        ->toThrow(ItemNotFoundException::class);
});

test('remap() clones objects along nested write paths', function () {
    $profile = new ArrayObject(['age' => 20]);
    $user = (object) ['profile' => $profile];
    $c = Collection::make([['user' => $user, 'new_age' => 21]]);
    $result = $c->remap(['user' => 'user', 'user.profile.age' => 'new_age']);

    expect($result->get('0.user.profile.age'))->toBe(21);
    expect($result->get('0.user'))->not->toBe($user);
    expect($result->get('0.user.profile'))->not->toBe($profile);
    expect($c->get('0.user.profile.age'))->toBe(20);
});

// =============================================================================
// cast()
// =============================================================================

test('cast() converts scalars', function () {
    $c = Collection::make([['i' => '3', 'f' => '1.5', 's' => 12, 'b' => 'false', 'y' => 'yes', 'z' => 0]]);

    expect($c->cast(['i' => 'int', 'f' => 'float', 's' => 'string', 'b' => 'bool', 'y' => 'bool', 'z' => 'boolean'])->first())
        ->toBe(['i' => 3, 'f' => 1.5, 's' => '12', 'b' => false, 'y' => true, 'z' => false]);
});

test('cast() parameters: float precision and decimal', function () {
    $c = Collection::make([['p' => '12.3456']]);
    expect($c->cast('p', 'float:2')->first()['p'])->toBe(12.35);
    expect($c->cast('p', 'decimal:1')->first()['p'])->toBe('12.3');
});

test('cast() array, json, object and collection', function () {
    $c = Collection::make([['a' => '["x"]', 'j' => '{"k":1}', 'o' => ['k' => 1], 'c' => [1, 2]]]);
    $r = $c->cast(['a' => 'array', 'j' => 'json', 'o' => 'object', 'c' => 'collection'])->first();

    expect($r['a'])->toBe(['x']);
    expect($r['j'])->toBe(['k' => 1]);
    expect($r['o'])->toBeInstanceOf(stdClass::class)->and($r['o']->k)->toBe(1);
    expect($r['c'])->toBeInstanceOf(Collection::class)->and($r['c']->all())->toBe([1, 2]);
});

test('cast() to object returns stdClass for PHP and JSON lists', function () {
    $c = Collection::make([['list' => [1, 2]], ['list' => '[1,2]']]);
    $objects = $c->cast('list', 'object')->pluck('list');

    foreach ($objects as $object) {
        expect($object)->toBeInstanceOf(stdClass::class);
        expect((array) $object)->toBe([1, 2]);
    }
});

test('cast() dates', function () {
    $c = Collection::make([['at' => '2026-10-07 10:30', 'd' => '07.10.2026', 'ts' => 0]]);
    $r = $c->cast(['at' => 'datetime', 'd' => 'date:d.m.Y', 'ts' => 'datetime'])->first();

    expect($r['at'])->toBeInstanceOf(DateTimeImmutable::class)->and($r['at']->format('H:i'))->toBe('10:30');
    expect($r['d']->format('Y-m-d H:i'))->toBe('2026-10-07 00:00');
    expect($r['ts']->getTimestamp())->toBe(0);
    expect($c->cast('d', 'datetime:d.m.Y')->first()['d']->format('H:i:s'))->toBe('00:00:00');
    expect($c->cast('at', 'timestamp')->first()['at'])->toBeInt();
    expect(get_class($c->cast('at', DateTime::class)->first()['at']))->toBe(DateTime::class);
    expect(fn () => $c->cast('d', 'date:Y-m-d'))->toThrow(InvalidArgumentException::class);
});

test('cast() with an explicit date format rejects invalid calendar dates', function () {
    $c = Collection::make([['d' => '2025-02-31']]);

    expect(fn () => $c->cast('d', 'date:Y-m-d'))->toThrow(InvalidArgumentException::class);
    expect($c->get('0.d'))->toBe('2025-02-31');
});

test('cast() enums and classes', function () {
    $c = Collection::make([['s' => 'active', 'z' => 'M', 'bad' => 'zzz', 'm' => 5]]);
    $r = $c->cast(['s' => CastStatus::class, 'z' => CastSize::class, 'bad' => CastStatus::class.':try', 'm' => CastMoney::class])->first();

    expect($r['s'])->toBe(CastStatus::Active);
    expect($r['z'])->toBe(CastSize::M);
    expect($r['bad'])->toBeNull();
    expect($r['m'])->toBeInstanceOf(CastMoney::class)->and($r['m']->cents)->toBe(5);
    expect(fn () => $c->cast('bad', CastStatus::class))->toThrow(ValueError::class);
});

test('cast() with callables, Caster objects, functions and chains', function () {
    $c = Collection::make(['k' => ['e' => '  A@X.COM ', 'p' => 9.99, 'n' => 2, 'w' => '  hi ']]);
    $r = $c->cast([
        'e' => ['trim', 'strtolower'],
        'p' => new CastMoneyCaster('USD'),
        'n' => fn ($v, $item, $key) => "{$key}:".($v * $item['p']),
        'w' => trim(...),
    ])->first();

    expect($r['e'])->toBe('a@x.com');
    expect($r['p'])->toBeInstanceOf(CastMoney::class)->and($r['p']->cents)->toBe(999)->and($r['p']->currency)->toBe('USD');
    expect($r['n'])->toBe('k:19.98');
    expect($r['w'])->toBe('hi');
});

test('cast() with a registered caster and arguments', function () {
    Collection::castUsing('cents', fn ($v, $item, $key, $multiplier = '100') => (int) round($v * (int) $multiplier));
    Collection::castUsing('usd', new CastMoneyCaster('USD'));

    $c = Collection::make([['p' => 1.5]]);
    expect($c->cast('p', 'cents')->first()['p'])->toBe(150);
    expect($c->cast('p', 'cents:1000')->first()['p'])->toBe(1500);
    expect($c->cast('p', 'usd')->first()['p']->currency)->toBe('USD');
});

test('cast() keeps null for named casters and skips missing paths', function () {
    $c = Collection::make([['a' => null], ['b' => '1']]);
    expect($c->cast(['a' => 'int', 'b' => 'int'])->all())->toBe([['a' => null], ['b' => 1]]);
});

test('cast() works with wildcards and **', function () {
    $c = Collection::make([['items' => [['q' => '2'], ['q' => '5']], 'meta' => ['q' => '1']]]);

    expect($c->cast('items.*.q', 'int')->get('0.items.*.q'))->toBe([2, 5]);
    expect($c->cast('**.q', 'int')->get('0.meta.q'))->toBe(1);
});

test('cast() clones objects and does not mutate the source', function () {
    $item = (object) ['n' => '1'];
    $r = Collection::make([$item])->cast('n', 'int');

    expect($r->first()->n)->toBe(1);
    expect($item->n)->toBe('1');
});

test('cast() rejects unknown casters', function () {
    expect(fn () => Collection::make([['a' => 1]])->cast('a', 'nope'))->toThrow(InvalidArgumentException::class);
    expect(fn () => Collection::make([['a' => 1]])->cast('a', 42))->toThrow(InvalidArgumentException::class);
});
