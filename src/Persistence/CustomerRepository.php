<?php

declare(strict_types=1);

namespace Axon\Phonebook\Persistence;

use Axon\Phonebook\Domain\Country;
use PDO;

/**
 * Reads from the `customer` table.
 *
 * Country filtering is pushed down to SQL (LIKE on the dial-code prefix);
 * validity filtering is handled in PHP because regex validation lives in the
 * domain layer and SQLite has no portable REGEXP support.
 */
final class CustomerRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Fetch customer rows, optionally restricted to a single country.
     *
     * @return list<CustomerRow>
     */
    public function findAll(?Country $country = null): array
    {
        if ($country === null) {
            $stmt = $this->pdo->query('SELECT id, name, phone FROM customer ORDER BY id ASC');
        } else {
            $stmt = $this->pdo->prepare(
                'SELECT id, name, phone FROM customer WHERE phone LIKE :prefix ORDER BY id ASC'
            );
            $stmt->execute([':prefix' => '(' . $country->dialDigits() . ')%']);
        }

        $rows = [];
        foreach ($stmt as $row) {
            $rows[] = new CustomerRow(
                id:    (int) $row['id'],
                name:  (string) $row['name'],
                phone: (string) $row['phone'],
            );
        }
        return $rows;
    }
}
