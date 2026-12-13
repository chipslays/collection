<?php

declare(strict_types=1);

test('the README quickstart matches the executable example and expected result', function () {
    $fixture = dirname(__DIR__).'/Fixtures/quickstart.php';
    $readme = file_get_contents(dirname(__DIR__, 2).'/README.md');
    $example = strstr(file_get_contents($fixture), '$users =');
    expect(str_replace("\r\n", "\n", $readme))->toContain(str_replace("\r\n", "\n", trim($example)));

    require $fixture;
    expect($names)->toBe([9 => 'Ada', 7 => 'Zoe']);
    expect($users->get('*[id].profile.name'))->toBe([7 => 'Zoe', 2 => 'Ben', 9 => 'Ada']);
});
