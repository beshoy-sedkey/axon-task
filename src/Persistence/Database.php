<?php

declare(strict_types=1);

namespace Axon\Phonebook\Persistence;

use PDO;
use RuntimeException;

/**
 * Thin factory that returns a configured PDO connection to a SQLite database.
 *
 * Centralising the PDO setup keeps connection options consistent across the
 * application and gives tests a single seam to swap an in-memory DB.
 */
final class Database
{
    public static function connect(string $sqlitePath): PDO
    {
        if ($sqlitePath !== ':memory:' && !is_readable($sqlitePath)) {
            throw new RuntimeException("SQLite database not readable: {$sqlitePath}");
        }

        $pdo = new PDO('sqlite:' . $sqlitePath);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

        return $pdo;
    }
}
