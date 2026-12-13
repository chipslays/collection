<?php

declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

$size = (int) ($argv[1] ?? 20000);
$runs = (int) ($argv[2] ?? 7);
if ($size < 1 || $runs < 1) {
    throw new InvalidArgumentException('Expected positive row and run counts.');
}

$rows = [];
for ($i = 1; $i <= $size; $i++) {
    $rows[] = ['id' => $i, 'user' => ['name' => 'user'.$i, 'age' => $i % 80]];
}
$c = collection($rows);
$root = collection(['rows' => $rows]);

printf("PHP %s (%s), %d rows, %d timed runs, CLI opcache %s\n", PHP_VERSION, PHP_OS_FAMILY, $size, $runs, ini_get('opcache.enable_cli') ? 'on' : 'off');
printf("%-36s %10s %10s %12s\n", 'operation', 'first ms', 'median ms', 'peak MiB');

$measure = static function (string $label, Closure $run) use ($runs): void {
    $start = hrtime(true);
    $run();
    $first = hrtime(true) - $start;
    $times = [];
    $peak = 0;
    for ($i = 0; $i < $runs; $i++) {
        memory_reset_peak_usage();
        $base = memory_get_usage();
        $start = hrtime(true);
        $run();
        $times[] = hrtime(true) - $start;
        $peak = max($peak, memory_get_peak_usage() - $base);
    }
    sort($times);
    $median = ($times[intdiv($runs - 1, 2)] + $times[intdiv($runs, 2)]) / 2;
    printf("%-36s %10.3f %10.3f %12.2f\n", $label, $first / 1e6, $median / 1e6, $peak / 1048576);
};

$measure('get rows.*.user.name', fn () => $root->get('rows.*.user.name'));
$measure('get **.name', fn () => $root->get('**.name'));
$measure('pluck user.name', fn () => $c->pluck('user.name'));
$measure('groupBy user.age', fn () => $c->groupBy('user.age'));
$measure('sortBy user.age', fn () => $c->sortBy('user.age'));
$measure('remap', fn () => $c->remap(['id' => 'id', 'name' => 'user.name']));
$measure('joinBy id', fn () => $c->joinBy($rows, 'id'));

foreach ([10, 100, 1000, 10000] as $n) {
    $ids = range($size + 1, $size + $n);
    $measure("whereInStrict miss $n", fn () => $c->whereInStrict('id', $ids));
    $measure("linear in_array miss $n", fn () => $c->filter(fn ($row) => in_array($row['id'], $ids, true)));
}
$ids = range(0, 9999);
$measure('whereInStrict early hits', fn () => $c->whereInStrict('user.age', $ids));
$measure('linear in_array early hits', fn () => $c->filter(fn ($row) => in_array($row['user']['age'], $ids, true)));
