<?php

declare(strict_types=1);

namespace Collection;

use Collection\Internal\PathParser;

/**
 * Immutable path. Only parse(), wildcard() and recursive() introduce selectors.
 */
final readonly class Path
{
    private array $tokens;

    /**
     * @param  list<array-key|array<string, mixed>>  $segments
     */
    private function __construct(private array $segments)
    {
        foreach ($segments as $i => $part) {
            if (is_int($part)) {
                $segments[$i] = (string) $part;
            }
        }

        $this->tokens = $segments;
    }

    /**
     * Create a path from literal keys. An empty path points to the root.
     */
    public static function of(string|int ...$segments): self
    {
        return new self(array_values($segments));
    }

    public static function parse(string $path, string $wildcard = '*', string $delimiter = '.'): self
    {
        PathParser::validate($wildcard, $delimiter);

        return new self($path === '\\@' ? [] : PathParser::parse($path, $wildcard, $delimiter));
    }

    public function key(string|int $key): self
    {
        return new self([...$this->segments, $key]);
    }

    public function append(self $path): self
    {
        return new self([...$this->segments, ...$path->segments]);
    }

    public function wildcard(string|int|self|null $keyBy = null): self
    {
        $keys = match (true) {
            $keyBy instanceof self => $keyBy->tokens(),
            $keyBy === null => null,
            default => self::parse((string) $keyBy)->tokens(),
        };

        return new self([...$this->segments, ['t' => 'w', 'k' => $keys]]);
    }

    public function recursive(): self
    {
        return new self([...$this->segments, ['t' => 'd']]);
    }

    public function isLiteral(): bool
    {
        return !array_any($this->segments, static fn ($segment) => is_array($segment));
    }

    /** @internal */
    public function tokens(): array
    {
        return $this->tokens;
    }

    /** @return list<array-key|array<string, mixed>> */
    public function segments(): array
    {
        return $this->segments;
    }
}
