<?php

declare(strict_types=1);

namespace Axon\Phonebook\Persistence;

/**
 * Plain row pulled from the `customer` table.
 *
 * Keeping the persistence-shape separate from {@see \Axon\Phonebook\Domain\PhoneNumber}
 * means storage details (column names, SQLite types) don't leak into the
 * domain layer.
 */
final class CustomerRow
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $phone,
    ) {
    }
}
