<?php

declare(strict_types=1);

namespace Collection\Internal;

use Closure;
use Collection\Exceptions\CsvException;
use Generator;
use InvalidArgumentException;
use LengthException;

/** @internal */
final readonly class CsvReader
{
    public function __construct(
        private TextSource $source,
        private bool|array|Closure $header,
        private string $delimiter,
        private string $enclosure,
        private string $escape,
        private bool $skipEmpty,
        private bool $trim,
        private bool $lineNumbers,
        private ?string $comment,
        private string|Closure $onMismatch,
        private ?int $maxRecordBytes,
    ) {
        $controls = $escape === '' ? [$delimiter, $enclosure] : [$delimiter, $enclosure, $escape];
        foreach ($controls as $control) {
            if (strlen($control) !== 1 || $control === "\r" || $control === "\n") {
                throw new InvalidArgumentException('CSV controls must be single bytes other than CR or LF.');
            }
        }
        if (count(array_unique($controls)) !== count($controls)) {
            throw new InvalidArgumentException('Delimiter, enclosure and escape must be distinct.');
        }
        if (is_string($onMismatch) && !in_array($onMismatch, ['throw', 'skip', 'pad'], true)) {
            throw new InvalidArgumentException('Expected throw, skip, pad or a closure for onMismatch.');
        }
        if (is_array($header) && !self::validNames($header)) {
            throw new InvalidArgumentException('CSV headers must be a non-empty list of unique, non-blank strings.');
        }
    }

    private static function validNames(mixed $names): bool
    {
        return is_array($names) && array_is_list($names) && $names !== []
            && array_all($names, static fn ($name) => is_string($name) && trim($name) !== '')
            && count(array_unique($names)) === count($names);
    }

    /** @return Generator<int, array<array-key, string|null>> */
    public function rows(): Generator
    {
        $names = is_array($this->header) ? $this->header : null;
        $index = 0;
        foreach ($this->records() as $line => $fields) {
            if ($this->trim) {
                $fields = array_map('trim', $fields);
            }
            if ($this->header !== false && $names === null) {
                $names = $this->header instanceof Closure ? ($this->header)($fields) : $fields;
                if (!self::validNames($names) || count($names) !== count($fields)) {
                    throw new CsvException($line, 'Expected one unique, non-blank name per column.');
                }

                continue;
            }

            if ($names !== null) {
                if (count($fields) !== count($names)) {
                    $fields = $this->repair($fields, $names, $line);
                    if ($fields === null) {
                        continue;
                    }
                }
                $fields = array_combine($names, $fields);
            }

            yield ($this->lineNumbers ? $line : $index++) => $fields;
        }
    }

    private function repair(array $fields, array $names, int $line): ?array
    {
        $expected = count($names);
        $actual = count($fields);
        if ($this->onMismatch === 'skip') {
            return null;
        }
        if ($this->onMismatch === 'pad' && $actual < $expected) {
            return array_pad($fields, $expected, null);
        }
        if ($this->onMismatch instanceof Closure) {
            $row = ($this->onMismatch)($fields, $names, $line);
            if ($row === null) {
                return null;
            }
            if (!is_array($row) || !array_is_list($row) || count($row) !== $expected
                || !array_all($row, static fn ($value) => $value === null || is_string($value))) {
                throw new CsvException($line, 'The repair callback must return a matching list of strings or nulls, or null to skip.', $expected, $actual);
            }

            return $row;
        }

        throw new CsvException($line, "Expected {$expected} columns, got {$actual}.", $expected, $actual);
    }

    /**
     * Physical lines are only filtered between records. Newlines in quoted
     * fields are data, including the original CRLF bytes.
     *
     * @return Generator<int, list<string>>
     */
    private function records(): Generator
    {
        $quoted = false;
        $field = '';
        $fields = [];
        $start = $bytes = 0;
        $padding = $this->trim ? str_replace([$this->delimiter, $this->enclosure], '', " \t") : '';
        foreach ($this->source->read() as $line => [$raw, $lineBytes]) {
            $text = TextSource::withoutEnding($raw);
            if (!$quoted) {
                $prefix = $padding === '' ? $text : ltrim($text, $padding);
                if (($this->skipEmpty && $prefix === '') || ($this->comment !== null && str_starts_with($prefix, $this->comment))) {
                    continue;
                }

                $start = $line;
                $bytes = 0;
            }
            $bytes += $lineBytes;
            if ($this->maxRecordBytes !== null && $bytes > $this->maxRecordBytes) {
                throw new LengthException("CSV record starting on line {$start} exceeds {$this->maxRecordBytes} bytes.");
            }

            if (!$quoted && !str_contains($text, $this->enclosure)) {
                yield $start => explode($this->delimiter, $text);

                continue;
            }

            $length = strlen($text);
            $i = 0;
            while (true) {
                if (!$quoted) {
                    if ($padding !== '') {
                        $i += strspn($text, $padding, $i);
                    }
                    if ($i < $length && $text[$i] === $this->enclosure) {
                        $quoted = true;
                        $i++;
                    } else {
                        $size = strcspn($text, $this->delimiter.$this->enclosure, $i);
                        $field = substr($text, $i, $size);
                        $i += $size;
                        if ($i < $length && $text[$i] === $this->enclosure) {
                            throw new CsvException($start, 'Unexpected enclosure in an unquoted field.');
                        }
                    }
                }

                while ($quoted && $i < $length) {
                    $size = strcspn($text, $this->enclosure.$this->escape, $i);
                    $field .= substr($text, $i, $size);
                    $i += $size;
                    if ($i === $length) {
                        break;
                    }
                    $char = $text[$i++];
                    if ($char === $this->escape) {
                        $field .= $i < $length && ($text[$i] === $this->enclosure || $text[$i] === $this->escape)
                            ? $text[$i++] : $char;
                    } elseif ($i < $length && $text[$i] === $this->enclosure) {
                        $field .= $this->enclosure;
                        $i++;
                    } else {
                        $quoted = false;
                        if ($padding !== '') {
                            $i += strspn($text, $padding, $i);
                        }
                    }
                }
                if ($quoted) {
                    $field .= substr($raw, $length);

                    break;
                }

                $fields[] = $field;
                $field = '';
                if ($i === $length) {
                    yield $start => $fields;
                    $fields = [];

                    break;
                }
                if ($text[$i++] !== $this->delimiter) {
                    throw new CsvException($start, 'Expected a delimiter after the closing enclosure.');
                }
            }
        }

        if ($quoted) {
            throw new CsvException($start, 'Unclosed quoted field.');
        }
    }
}
