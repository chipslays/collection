<?php

declare(strict_types=1);

namespace Collection;

/**
 * An immutable sequence of literal keys relative to a collection or item.
 */
final readonly class Path
{
    /**
     * @param  list<array-key>  $segments
     */
    private function __construct(private array $segments) {}

    /**
     * Create a path from literal keys. An empty path points to the root.
     */
    public static function of(string|int ...$segments): self
    {
        return new self(array_values($segments));
    }

    /**
     * @return list<array-key>
     */
    public function segments(): array
    {
        return $this->segments;
    }
}
