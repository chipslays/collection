<?php

declare(strict_types=1);

use Collection\Exceptions\CsvException;
use Collection\LazyCollection;
use Collection\Path;

function lazyFileStream(string $contents)
{
    $stream = fopen('php://memory', 'w+b');
    fwrite($stream, $contents);
    rewind($stream);

    return $stream;
}

test('lines preserves whitespace and zero by default and can retain original line endings and numbers', function () {
    $text = "\xEF\xBB\xBFone\r\n  # heading\n \t \n0\r\n\n  last ";
    $factory = fn () => lazyFileStream($text);
    expect(LazyCollection::lines($factory)->all())->toBe(['one', '  # heading', " \t ", '0', '', '  last ']);
    expect(LazyCollection::lines($factory, trim: true, skipEmpty: true, lineNumbers: true, comment: '#', keepLineEndings: true)->all())
        ->toBe([1 => "one\r\n", 4 => "0\r\n", 6 => 'last']);
    expect(LazyCollection::lines($factory, stripBom: false)->first())->toBe("\xEF\xBB\xBFone");
    expect(LazyCollection::lines($factory, skip: 3, skipEmpty: true)->all())->toBe(['0', '  last ']);
    expect(LazyCollection::lines(fn () => lazyFileStream("\xEF\xBB\xBF"))->all())->toBe([]);
    expect(LazyCollection::lines(fn () => lazyFileStream("0\n"))->all())->toBe(['0']);
});

test('paths open lazily, reopen on repeat and close after early termination', function () {
    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'collection-'.bin2hex(random_bytes(10)).'.csv';
    $rows = LazyCollection::csv($path);
    expect($rows->take(0)->all())->toBe([]);
    expect(fn () => $rows->first())->toThrow(RuntimeException::class, 'Cannot open');
    try {
        file_put_contents($path, "x,y\n1,2\n3,4\n");
        expect($rows->first())->toBe(['x' => '1', 'y' => '2']);
        file_put_contents($path, "x,y\n5,6\n");
        expect($rows->all())->toBe([['x' => '5', 'y' => '6']]);
        expect(LazyCollection::lines($path, skip: 1)->all())->toBe(['5,6']);
    } finally {
        if (file_exists($path)) {
            unlink($path);
        }
    }
});

test('streams belong to the caller and do not read past take', function () {
    $stream = lazyFileStream("preamble\nid,name\n1,Ada\n2,Grace\n");
    expect(LazyCollection::lines($stream)->take(1)->all())->toBe(['preamble']);
    expect(LazyCollection::csv($stream)->first())->toBe(['id' => '1', 'name' => 'Ada']);
    expect(fgets($stream))->toBe("2,Grace\n");
    rewind($stream);
    expect(LazyCollection::lines($stream)->count())->toBe(4);
    expect(is_resource($stream))->toBeTrue();
    fclose($stream);
});

test('factory streams close on early exit, exhaustion and parsing errors', function () {
    $opened = [];
    $rows = LazyCollection::csv(function () use (&$opened) {
        return $opened[] = lazyFileStream("x,y\n1,2\n3\n");
    });
    expect($rows->take(0)->all())->toBe([]);
    expect($opened)->toBe([]);
    expect($rows->first())->toBe(['x' => '1', 'y' => '2']);
    expect(is_resource($opened[0]))->toBeFalse();
    expect(fn () => $rows->all())->toThrow(CsvException::class);
    expect(is_resource($opened[1]))->toBeFalse();
    LazyCollection::lines(function () use (&$opened) {
        return $opened[] = lazyFileStream("one\n");
    })->all();
    expect(is_resource($opened[2]))->toBeFalse();
    expect(fn () => LazyCollection::csv(fn () => false)->first())->toThrow(RuntimeException::class);
    $stream = fopen('php://output', 'wb');
    expect(fn () => LazyCollection::lines($stream)->all())->toThrow(RuntimeException::class, 'not readable');
    expect(is_resource($stream))->toBeTrue();
    fclose($stream);
});

test('CSV works with existing transformations and custom path settings', function () {
    $records = LazyCollection::csv(
        fn () => lazyFileStream("user.id;active\n001;yes\n002;no\n"),
        delimiter: ';',
        wildcard: '#',
        pathDelimiter: '/',
    )->cast(['active' => 'strict_bool'])->where('active')->collect();
    expect($records->get('#/user.id'))->toBe(['001']);
});

test('CSV preserves multiline content, blank lines, doubled quotes and physical record positions', function () {
    $data = "\xEF\xBB\xBF\"id\",\"note\"\r\n# skip\r\n1,\"a,b\r\n\r\n# part of the text\r\nsay \"\"hi\"\"\"\r\n\r\n2,\"\"\n3,";
    $rows = LazyCollection::csv(fn () => lazyFileStream($data), comment: '#', lineNumbers: true);
    expect($rows->all())->toBe([
        3 => ['id' => '1', 'note' => "a,b\r\n\r\n# part of the text\r\nsay \"hi\""],
        8 => ['id' => '2', 'note' => ''],
        9 => ['id' => '3', 'note' => ''],
    ]);
    expect($rows->pluck('id')->all())->toBe(['1', '2', '3']);
});

test('CSV supports custom column names, header mapping and raw positional rows', function () {
    $factory = fn () => lazyFileStream("metadata\n# note\n ID ; Name \n01; Ada \n");
    $rows = LazyCollection::csv($factory, header: fn ($keys) => array_map('strtolower', $keys), delimiter: ';', trim: true, skip: 1, comment: '#');
    expect($rows->first())->toBe(['id' => '01', 'name' => 'Ada']);
    expect(LazyCollection::csv($factory, header: ['user.id', 'person'], delimiter: ';', skip: 3, pathDelimiter: '/')->pluck(Path::of('user.id'))->all())->toBe(['01']);
    expect(LazyCollection::csv($factory, header: false, delimiter: ';', skip: 3)->all())->toBe([['01', ' Ada ']]);
    expect(LazyCollection::csv(fn () => lazyFileStream("\n0\n1,2\n"), header: false, skipEmpty: false)->all())->toBe([[''], ['0'], ['1', '2']]);
    expect(LazyCollection::csv(fn () => lazyFileStream(''))->all())->toBe([]);
    expect(LazyCollection::csv(fn () => lazyFileStream("id\n"))->all())->toBe([]);
});

test('CSV supports tab separators, custom enclosures and optional escaping', function () {
    $data = "id\ttext\n1\t'hello\tworld'\n2\t'it\\'s fine'\n3\t'it''s fine'";
    $rows = LazyCollection::csv(fn () => lazyFileStream($data), delimiter: "\t", enclosure: "'", escape: '\\');
    expect($rows->pluck('text')->all())->toBe(["hello\tworld", "it's fine", "it's fine"]);
});

test('CSV trimming accepts padded quoted fields and retains tab delimiters', function () {
    $stream = lazyFileStream("  # intro\n  \n \"name\"  , title\n \"Ada\" , \" hello, world \" \n");
    expect(LazyCollection::csv($stream, trim: true, comment: '#', lineNumbers: true)->all())
        ->toBe([4 => ['name' => 'Ada', 'title' => 'hello, world']]);
    $tabs = lazyFileStream("a\tb\tc\n\t\" x \"\t\n");
    expect(LazyCollection::csv($tabs, trim: true, delimiter: "\t")->first())->toBe(['a' => '', 'b' => 'x', 'c' => '']);
});

test('CSV rejects malformed headers before losing data', function () {
    foreach (["a,a\n", "a, \n", "a, a\n"] as $header) {
        expect(fn () => LazyCollection::csv(fn () => lazyFileStream($header), trim: true)->all())->toThrow(CsvException::class, 'line 1');
    }
    expect(fn () => LazyCollection::csv(fn () => lazyFileStream("a,b\n"), header: fn () => ['only'])->all())->toThrow(CsvException::class);
    expect(fn () => LazyCollection::csv('unused', header: ['x', 'x']))->toThrow(InvalidArgumentException::class);
});

test('CSV width policies never discard extra fields implicitly', function () {
    $factory = fn () => lazyFileStream("a,b\n1\n2,3\n4,5,6\n");
    try {
        LazyCollection::csv($factory)->all();
        test()->fail('Expected a column mismatch.');
    } catch (CsvException $e) {
        expect([$e->startLine, $e->expectedColumns, $e->actualColumns])->toBe([2, 2, 1]);
    }
    expect(LazyCollection::csv($factory, onMismatch: 'skip')->all())->toBe([['a' => '2', 'b' => '3']]);
    expect(LazyCollection::csv($factory, onMismatch: 'pad')->first())->toBe(['a' => '1', 'b' => null]);
    expect(fn () => LazyCollection::csv($factory, onMismatch: 'pad')->all())->toThrow(CsvException::class, 'line 4');
    $repair = fn ($fields, $names, $line) => $line === 2 ? null : array_slice($fields, 0, count($names));
    expect(LazyCollection::csv($factory, onMismatch: $repair, lineNumbers: true)->all())->toBe([
        3 => ['a' => '2', 'b' => '3'],
        4 => ['a' => '4', 'b' => '5'],
    ]);
    expect(fn () => LazyCollection::csv($factory, onMismatch: fn () => ['one'])->all())->toThrow(CsvException::class, 'repair');
});

test('syntax errors retain the starting line and cannot be hidden by width policies', function () {
    foreach (["\"open\nnext", '"closed"tail', 'abc"def'] as $bad) {
        $rows = LazyCollection::csv(fn () => lazyFileStream("x\nok\n".$bad), onMismatch: 'skip');
        expect($rows->take(1)->all())->toBe([['x' => 'ok']]);
        expect(fn () => $rows->all())->toThrow(CsvException::class, 'line 3');
    }
});

test('explicit encodings are validated and converted to UTF-8 per line', function () {
    $factory = fn () => lazyFileStream(mb_convert_encoding("имя\nАлиса\n", 'Windows-1251', 'UTF-8'));
    expect(LazyCollection::lines($factory, encoding: 'Windows-1251')->all())->toBe(['имя', 'Алиса']);
    expect(LazyCollection::csv($factory, encoding: 'Windows-1251')->first())->toBe(['имя' => 'Алиса']);
    expect(fn () => LazyCollection::lines($factory, encoding: 'UTF-8')->first())->toThrow(UnexpectedValueException::class, 'line 1');
    expect(fn () => LazyCollection::lines($factory, encoding: 'invalid-encoding'))->toThrow(InvalidArgumentException::class);
});

test('byte limits reject oversized physical lines and multiline records', function () {
    $factory = fn () => lazyFileStream("abc\n12345");
    expect(LazyCollection::lines($factory, maxLineBytes: 4)->first())->toBe('abc');
    expect(fn () => LazyCollection::lines($factory, maxLineBytes: 4)->all())->toThrow(LengthException::class, 'Line 2');
    expect(fn () => LazyCollection::csv(fn () => lazyFileStream("v\n\"ab\ncd\"\n"), maxRecordBytes: 6)->all())
        ->toThrow(LengthException::class, 'line 2');
});

test('invalid file controls fail before opening the source', function () {
    foreach ([['delimiter' => 'xx'], ['escape' => '"'], ['comment' => ''], ['skip' => -1], ['maxRecordBytes' => 0], ['onMismatch' => 'ignore']] as $options) {
        expect(fn () => LazyCollection::csv('unused', ...$options))->toThrow(InvalidArgumentException::class);
    }
    expect(fn () => LazyCollection::lines(null))->toThrow(InvalidArgumentException::class);
});

test('CSV round trips records written by PHP with RFC-style doubled quotes', function () {
    $stream = lazyFileStream('');
    $rows = [];
    $fields = ['0', '', 'plain', '"', 'a,b', 'a""b', ' space ', "first\nsecond", "a\r\nb", 'C:\\log\\', 'Привет'];
    foreach ($fields as $a) {
        foreach ($fields as $b) {
            $row = [$a, $b, '', $a];
            fputcsv($stream, $row, escape: '');
            $rows[] = $row;
        }
    }
    rewind($stream);
    expect(LazyCollection::csv($stream, header: false)->all())->toBe($rows);
    fclose($stream);
});
