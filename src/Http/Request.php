<?php

declare(strict_types=1);

namespace Axon\Phonebook\Http;

/**
 * Tiny read-only abstraction over $_GET so controllers and tests don't have
 * to share globals.
 */
final class Request
{
    /**
     * @param array<string,mixed> $query
     */
    public function __construct(private readonly array $query)
    {
    }

    public static function fromGlobals(): self
    {
        return new self($_GET);
    }

    /**
     * @return array<string,mixed>
     */
    public function query(): array
    {
        return $this->query;
    }
}
