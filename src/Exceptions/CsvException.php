<?php

declare(strict_types=1);

namespace Collection\Exceptions;

use UnexpectedValueException;

/** Invalid CSV data. The line number is the start of the logical record. */
final class CsvException extends UnexpectedValueException
{
    public function __construct(
        public readonly int $startLine,
        string $reason,
        public readonly ?int $expectedColumns = null,
        public readonly ?int $actualColumns = null,
    ) {
        parent::__construct("CSV record starting on line {$startLine}: {$reason}");
    }
}
