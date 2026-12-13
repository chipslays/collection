<?php

declare(strict_types=1);

namespace CollectionTypeFixtures;

use Collection\Collection;
use Collection\Contracts\Arrayable;
use Collection\LazyCollection;

use function PHPStan\Testing\assertType;

final class User
{
    public function __construct(public readonly string $name) {}
}

/**
 * @implements Arrayable<string, User>
 */
final class Users implements Arrayable
{
    /**
     * @param  array<string, User>  $items
     */
    public function __construct(private array $items) {}

    /**
     * @return array<string, User>
     */
    public function toArray(): array
    {
        return $this->items;
    }
}

/**
 * @param  array<string, User>  $input
 */
function collectionTypeInference(array $input): void
{
    $users = Collection::make($input);
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', $users);
    assertType('array<string, CollectionTypeFixtures\User>', $users->all());
    assertType('CollectionTypeFixtures\User|null', $users->first());
    assertType('CollectionTypeFixtures\User', $users->first(default: fn () => new User('Fallback')));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', $users->filter(fn ($user) => $user->name !== ''));
    assertType('Collection\Collection<string, string>', $users->map(fn ($user) => $user->name));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', $users->wherePresent('name'));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', $users->whereMissing('name'));
    assertType('Collection\Collection<(int|string), CollectionTypeFixtures\User>', $users->keyByOrFail('name'));
    assertType('Collection\LazyCollection<string, CollectionTypeFixtures\User>', $users->lazy());
    assertType('Collection\Collection<string, string>', $users->lazy()->map(fn ($user) => $user->name)->take(2)->collect());
    assertType('Collection\LazyCollection<string, CollectionTypeFixtures\User>', LazyCollection::make($input)->remember());
    assertType('Collection\LazyCollection<int, int>', LazyCollection::range(0, 10)->filter(fn ($n) => $n > 1));
    assertType('Collection\LazyCollection<int, string>', LazyCollection::lines('events.log')->take(5));
    assertType('Collection\LazyCollection<int, array<string|null>>', LazyCollection::csv('orders.csv'));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', $users->semiJoinBy([], 'name'));

    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', new Collection($input));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', collection($input));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', Collection::make($users));
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', Collection::make(new Users($input)));
    assertType('Collection\Collection<(int|string), mixed>', Collection::make('{"name":"Alice"}'));

    $iterable = (static function () use ($input) {
        yield from $input;
    })();
    assertType('Collection\Collection<string, CollectionTypeFixtures\User>', Collection::make($iterable));

    foreach ($users as $key => $user) {
        assertType('string', $key);
        assertType('CollectionTypeFixtures\User', $user);
    }
}
