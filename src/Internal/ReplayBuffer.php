<?php

declare(strict_types=1);

namespace Collection\Internal;

use Generator;
use IteratorAggregate;
use Throwable;

/**
 * Cache by position, since two source records may have the same key.
 *
 * @internal
 *
 * @implements IteratorAggregate<array-key, mixed>
 */
final class ReplayBuffer implements IteratorAggregate
{
    private array $entries = [];

    private ?Throwable $failure = null;

    public function __construct(private ?Generator $source) {}

    public function getIterator(): Generator
    {
        for ($i = 0; ; $i++) {
            if (!isset($this->entries[$i])) {
                if ($this->failure !== null) {
                    throw $this->failure;
                }
                if ($this->source === null) {
                    return;
                }

                try {
                    if ($i > 0) {
                        $this->source->next();
                    }
                    if (!$this->source->valid()) {
                        $this->source = null;

                        return;
                    }

                    $this->entries[] = [$this->source->key(), $this->source->current()];
                } catch (Throwable $failure) {
                    $this->source = null;
                    $this->failure = $failure;

                    throw $failure;
                }
            }

            [$key, $value] = $this->entries[$i];
            yield $key => $value;
        }
    }
}
