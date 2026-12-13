<?php

declare(strict_types=1);

namespace Collection\Internal;

use Closure;
use Generator;
use InvalidArgumentException;
use LengthException;
use RuntimeException;
use UnexpectedValueException;
use ValueError;

/** @internal */
final readonly class TextSource
{
    private const string BOM = "\xEF\xBB\xBF";

    public function __construct(
        private mixed $source,
        private int $skip,
        private ?string $encoding,
        private bool $stripBom,
        private ?int $byteLimit,
    ) {
        if (!is_string($source) && !$source instanceof Closure && !self::isStream($source)) {
            throw new InvalidArgumentException('Expected a file path, an open stream or a stream factory.');
        }
        if ($skip < 0) {
            throw new InvalidArgumentException('The number of lines to skip must be non-negative.');
        }
        if ($byteLimit !== null && ($byteLimit < 1 || $byteLimit > PHP_INT_MAX - 2)) {
            throw new InvalidArgumentException('The byte limit must be positive and leave room for a line terminator.');
        }
        if ($encoding !== null) {
            try {
                if (mb_convert_encoding("A\r\n", $encoding, 'UTF-8') !== "A\r\n") {
                    throw new InvalidArgumentException('Expected an ASCII-compatible source encoding.');
                }
            } catch (ValueError $error) {
                throw new InvalidArgumentException("Unknown source encoding [{$encoding}].", previous: $error);
            }
        }
    }

    private static function isStream(mixed $value): bool
    {
        return is_resource($value) && get_resource_type($value) === 'stream';
    }

    /** @return resource */
    private static function open(string $path)
    {
        if ($path === '' || str_contains($path, "\0")) {
            throw new InvalidArgumentException('Expected a non-empty path without null bytes.');
        }

        set_error_handler(static function () use ($path): never {
            throw new RuntimeException("Cannot open [{$path}] for reading.");
        }, E_WARNING);
        try {
            $stream = fopen($path, 'rb');
        } finally {
            restore_error_handler();
        }
        if ($stream === false) {
            throw new RuntimeException("Cannot open [{$path}] for reading.");
        }

        return $stream;
    }

    /** @return Generator<int, array{string, int}> Physical line number => [text, source bytes]. */
    public function read(): Generator
    {
        $owned = is_string($this->source) || $this->source instanceof Closure;
        $stream = match (true) {
            is_string($this->source) => self::open($this->source),
            $this->source instanceof Closure => ($this->source)(),
            default => $this->source,
        };

        if (!self::isStream($stream)) {
            throw new RuntimeException('Expected an open stream from the source.');
        }

        try {
            $mode = stream_get_meta_data($stream)['mode'];
            if (!str_contains($mode, 'r') && !str_contains($mode, '+')) {
                throw new RuntimeException('The source stream is not readable.');
            }
            $length = $this->byteLimit === null ? null : $this->byteLimit + 2;
            for ($number = 1; ; $number++) {
                $line = @fgets($stream, $length);
                if ($line === false) {
                    if (feof($stream)) {
                        return;
                    }

                    throw new RuntimeException("Cannot read line {$number}.");
                }
                $bytes = strlen($line);
                if ($this->byteLimit !== null && $bytes > $this->byteLimit) {
                    throw new LengthException("Line {$number} exceeds the limit of {$this->byteLimit} bytes.");
                }
                if ($number <= $this->skip) {
                    continue;
                }

                if ($number === 1 && $this->stripBom && str_starts_with($line, self::BOM)) {
                    $line = substr($line, 3);
                    if ($line === '') {
                        return;
                    }
                }
                if ($this->encoding !== null) {
                    if (!mb_check_encoding($line, $this->encoding)) {
                        throw new UnexpectedValueException("Invalid {$this->encoding} on line {$number}.");
                    }
                    $line = mb_convert_encoding($line, 'UTF-8', $this->encoding);
                }

                yield $number => [$line, $bytes];
            }
        } finally {
            if ($owned && is_resource($stream)) {
                fclose($stream);
            }
        }
    }

    public static function withoutEnding(string $line): string
    {
        if (str_ends_with($line, "\r\n")) {
            return substr($line, 0, -2);
        }

        return str_ends_with($line, "\n") ? substr($line, 0, -1) : $line;
    }

    /** @return Generator<int, string> */
    public function lines(bool $skipEmpty, bool $trim, bool $keepLineEndings, bool $lineNumbers, ?string $comment): Generator
    {
        $index = 0;
        foreach ($this->read() as $number => [$line]) {
            $text = self::withoutEnding($line);
            $value = $trim ? trim($text) : $text;
            if (($skipEmpty && $value === '') || ($comment !== null && str_starts_with($value, $comment))) {
                continue;
            }

            yield ($lineNumbers ? $number : $index++) => $keepLineEndings ? $value.substr($line, strlen($text)) : $value;
        }
    }
}
