<?php

declare(strict_types=1);

namespace Collection\Internal;

use InvalidArgumentException;

/** @internal */
final class PathParser
{
    public const string LITERAL_PATH_PREFIX = '\\@/';

    /**
     * Parsed paths, keyed by mode + wildcard + delimiter + path.
     *
     * @var array<string, list<string|array<string, mixed>>>
     */
    private static array $pathCache = [];

    private function __construct(private string $wildcard, private string $delimiter) {}

    public static function validate(string $wildcard, string $delimiter): void
    {
        if ($delimiter === '' || $wildcard === '') {
            throw new InvalidArgumentException('The wildcard and the delimiter must not be empty.');
        }

        if (str_contains($wildcard, $delimiter) || str_contains($delimiter, $wildcard)) {
            throw new InvalidArgumentException('The wildcard and the delimiter must not overlap.');
        }

        if (str_contains($wildcard.$delimiter, '\\')) {
            throw new InvalidArgumentException('The backslash is reserved for escaping in paths.');
        }
    }

    public static function parse(string $path, string $wildcard, string $delimiter, bool $wildcards = true): array
    {
        $cacheKey = ($wildcards ? '1' : '0').strlen($wildcard).':'.$wildcard.strlen($delimiter).':'.$delimiter.$path;

        if (isset(self::$pathCache[$cacheKey])) {
            return self::$pathCache[$cacheKey];
        }

        if (count(self::$pathCache) >= 2048) {
            self::$pathCache = [];
        }

        $segments = str_starts_with($path, self::LITERAL_PATH_PREFIX)
            ? array_map('rawurldecode', explode('/', substr($path, strlen(self::LITERAL_PATH_PREFIX))))
            : (new self($wildcard, $delimiter))->tokenizePath($path, $wildcards);

        return self::$pathCache[$cacheKey] = $segments;
    }

    /**
     * Split a path string into segments, honouring escapes, named wildcards and recursive descent.
     */
    private function tokenizePath(string $path, bool $wildcards): array
    {
        $delimiter = $this->delimiter;
        $wildcard = $this->wildcard;
        $dLength = strlen($delimiter);
        $length = strlen($path);

        $segments = [];
        $buffer = '';
        $literal = false;
        $named = null;
        $i = 0;

        while ($i < $length) {
            $char = $path[$i];

            if ($char === '\\' && $i + 1 < $length) {
                foreach ([$delimiter, $wildcard, '\\', '['] as $escapable) {
                    if (substr_compare($path, $escapable, $i + 1, strlen($escapable)) === 0) {
                        $buffer .= $escapable;
                        $literal = true;
                        $i += 1 + strlen($escapable);

                        continue 2;
                    }
                }
            }

            if (substr_compare($path, $delimiter, $i, $dLength) === 0) {
                $segments[] = $this->makeSegment($buffer, $literal, $named, $wildcards);
                $buffer = '';
                $literal = false;
                $named = null;
                $i += $dLength;

                continue;
            }

            if ($wildcards && $char === '[' && $buffer === $wildcard && !$literal && $named === null) {
                $close = self::findClosingBracket($path, $i + 1);

                if ($close !== null) {
                    $content = substr($path, $i + 1, $close - $i - 1);
                    $named = $this->tokenizePath($content, true);
                    $i = $close + 1;

                    continue;
                }
            }

            $buffer .= $char;
            $i++;
        }

        $segments[] = $this->makeSegment($buffer, $literal, $named, $wildcards);

        return $segments;
    }

    /**
     * Build a segment for one delimiter-separated part of a path.
     */
    private function makeSegment(string $buffer, bool $literal, ?array $named, bool $wildcards): string|array
    {
        if ($wildcards && !$literal) {
            if ($buffer === $this->wildcard) {
                return ['t' => 'w', 'k' => $named];
            }

            if ($buffer === $this->wildcard.$this->wildcard) {
                return ['t' => 'd'];
            }
        }

        return $buffer;
    }

    private static function findClosingBracket(string $path, int $start): ?int
    {
        $depth = 1;
        $quote = null;

        for ($j = $start, $length = strlen($path); $j < $length; $j++) {
            $char = $path[$j];

            if ($quote !== null) {
                if ($char === '\\') {
                    $j++;
                } elseif ($char === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($char === '"' || $char === "'") {
                $quote = $char;
            } elseif ($char === '\\') {
                $j++;
            } elseif ($char === '[') {
                $depth++;
            } elseif ($char === ']' && --$depth === 0) {
                return $j;
            }
        }

        return null;
    }
}
