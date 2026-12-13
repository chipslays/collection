<?php

declare(strict_types=1);

use Symfony\Component\Process\Process;

return static function (array $examples): array {
    $source = <<<'PHP'
<?php
declare(strict_types=1);
require 'vendor/autoload.php';
use Collection\Collection;
use Collection\LazyCollection;
use Collection\Path;

set_error_handler(static function ($level, $message) {
    throw new ErrorException($message);
});

function displayResult(mixed $value): string
{
    if ($value instanceof Collection || $value instanceof LazyCollection) {
        $value = $value->all();
    }
    if (!is_array($value)) {
        return $value === null ? 'null' : str_replace(["\r", "\n"], ['\r', '\n'], var_export($value, true));
    }
    $parts = [];
    $list = array_is_list($value);
    foreach ($value as $key => $item) {
        $parts[] = ($list ? '' : displayResult($key).' => ').displayResult($item);
    }
    return '['.implode(', ', $parts).']';
}

function runExample(string $name, Closure $example): void
{
    try {
        echo json_encode([$name, displayResult($example())], JSON_THROW_ON_ERROR), PHP_EOL;
    } catch (Throwable $e) {
        fwrite(fopen('php://stderr', 'w'), $name.': '.$e->getMessage().PHP_EOL);
    }
}

PHP;
    foreach ($examples as $name => $code) {
        $source .= 'runExample('.var_export($name, true).", static function () {\n".$code."\n});\n";
    }

    $process = new Process([PHP_BINARY], dirname(__DIR__, 2));
    $process->setInput($source)->mustRun();
    if ($process->getErrorOutput() !== '') {
        throw new RuntimeException($process->getErrorOutput());
    }

    $results = [];
    foreach (explode("\n", trim($process->getOutput())) as $line) {
        [$name, $value] = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
        $results[$name] = $value;
    }

    return $results;
};
