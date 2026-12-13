<?php

declare(strict_types=1);

use Collection\LazyCollection;

require dirname(__DIR__).'/vendor/autoload.php';

$size = (int) ($argv[1] ?? 1000000);
$batch = (int) ($argv[2] ?? 500);
if ($size < 1 || $batch < 1) {
    throw new InvalidArgumentException('Expected positive row and batch counts.');
}

$reads = 0;
$rows = LazyCollection::make(static function () use ($size, &$reads) {
    for ($i = 1; $i <= $size; $i++) {
        $reads++;
        yield ['meta' => ['id' => (string) $i], 'active' => $i % 2 === 0];
    }
});
$start = hrtime(true);
$total = 0;
$pipeline = $rows->where('active')
    ->remapStrict(['id' => 'meta.id'])
    ->cast('id', 'strict_int')
    ->chunk($batch, preserveKeys: false);

foreach ($pipeline as $chunk) {
    $total += $chunk->sum('id');
}
$even = intdiv($size, 2);
if ($total !== $even * ($even + 1) || $reads !== $size) {
    throw new RuntimeException('Unexpected checksum or read count.');
}

printf("PHP %s, %d rows, batch %d, sum %d, %.3f s, peak %.2f MiB\n",
    PHP_VERSION, $size, $batch, $total, (hrtime(true) - $start) / 1e9, memory_get_peak_usage(true) / 1048576,
);
