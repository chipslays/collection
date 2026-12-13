<?php

declare(strict_types=1);

test('the reference covers public signatures and links them from the method index', function () {
    $root = dirname(__DIR__, 2).'/docs/';
    $index = file_get_contents($root.'methods.md');
    $api = require __DIR__.'/../Docs/api.php';
    foreach (glob($root.'reference/*.md') as $file) {
        $sections = explode("\n## ", str_replace("\r\n", "\n", file_get_contents($file)));
        array_shift($sections);
        foreach ($sections as $section) {
            expect(preg_match('/^((?:\w+::)?(\w+))\(\)\n\n\*\*(\w+)\*\*.*?```text\n(.*?)\n```/s', $section, $matches))->toBe(1, $file);
            [, $title, $name, $owner, $signature] = $matches;
            $owner = $owner === 'Global' ? 'Helpers' : $owner;
            expect($signature)->toBe($api[$owner][$name] ?? null, $owner.'::'.$name);
            expect($index)->toContain('(reference/'.basename($file).'#'.strtolower(str_replace('::', '', $title)).')');
            expect($section)->toContain('```php');
            unset($api[$owner][$name]);
        }
    }

    expect(array_filter($api))->toBe([]);
});

test('published PHP examples return their displayed results', function () {
    $root = dirname(__DIR__, 2).'/docs/';
    $run = require __DIR__.'/../Docs/examples.php';
    $ignored = [];
    foreach (array_merge(glob($root.'*.md'), glob($root.'reference/*.md')) as $file) {
        $markdown = str_replace("\r\n", "\n", file_get_contents($file));
        preg_match_all('/^```php([^\n]*)\n(.*?)\n```/ms', $markdown, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        $examples = $expected = [];
        foreach ($matches as $match) {
            $name = basename($file).':'.(substr_count(substr($markdown, 0, $match[0][1]), "\n") + 1);
            if (trim($match[1][0]) === 'ignore') {
                $ignored[] = basename($file);

                continue;
            }

            $code = preg_replace('/^use Collection\\\\(Collection|Path|LazyCollection);\n/m', '', $match[2][0]);
            expect(str_contains($code, "\n// => "))->toBeTrue($name);
            [$examples[$name], $expected[$name]] = explode("\n// => ", $code, 2);
        }

        if ($examples) {
            expect($run($examples))->toBe($expected, $file);
        }
    }

    sort($ignored);
    expect(array_count_values($ignored))->toBe([
        'getting-started.md' => 1,
        'integrations.md' => 1,
        'laravel.md' => 1,
        'pipelines.md' => 4, // dump() and dd() with and without context
    ]);
});
