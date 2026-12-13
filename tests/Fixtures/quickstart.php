<?php

declare(strict_types=1);

$users = collection([
    ['id' => 7, 'active' => true, 'profile' => ['name' => 'Zoe']],
    ['id' => 2, 'active' => false, 'profile' => ['name' => 'Ben']],
    ['id' => 9, 'active' => true, 'profile' => ['name' => 'Ada']],
]);

$names = $users
    ->where('active')
    ->sortBy('profile.name')
    ->pluck('profile.name', 'id')
    ->all();

// [9 => 'Ada', 7 => 'Zoe']
