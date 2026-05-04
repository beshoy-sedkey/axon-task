<?php

declare(strict_types=1);

namespace Axon\Phonebook\Application;

/**
 * Generic page-of-results envelope.
 *
 * @template T
 */
final class PaginatedResult
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public readonly array $items,
        public readonly int $total,
        public readonly int $page,
        public readonly int $perPage,
    ) {
    }

    public function totalPages(): int
    {
        if ($this->perPage <= 0 || $this->total === 0) {
            return 1;
        }
        return (int) ceil($this->total / $this->perPage);
    }

    public function hasPrevious(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->totalPages();
    }

    public function isEmpty(): bool
    {
        return $this->items === [];
    }
}
