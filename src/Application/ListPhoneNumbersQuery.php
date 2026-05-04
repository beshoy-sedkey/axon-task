<?php

declare(strict_types=1);

namespace Axon\Phonebook\Application;

use Axon\Phonebook\Domain\Country;
use Axon\Phonebook\Domain\ValidationState;

/**
 * Filter + pagination input for the phone-number listing.
 *
 * Constructed centrally via {@see fromInput()} so we have one place that
 * sanitises external (HTTP) values into typed domain objects.
 */
final class ListPhoneNumbersQuery
{
    public const DEFAULT_PER_PAGE = 10;

    public function __construct(
        public readonly ?Country $country,
        public readonly ?ValidationState $state,
        public readonly int $page,
        public readonly int $perPage,
    ) {
    }

    /**
     * Build a query from raw HTTP-ish input. Unknown values are silently
     * discarded (treated as "no filter") rather than throwing — the listing
     * page should never 500 just because somebody hand-edited a URL.
     *
     * @param array<string,mixed> $input
     */
    public static function fromInput(array $input, int $perPage = self::DEFAULT_PER_PAGE): self
    {
        $country = isset($input['country']) && is_string($input['country']) && $input['country'] !== ''
            ? Country::tryFrom($input['country'])
            : null;

        $state = isset($input['state']) && is_string($input['state']) && $input['state'] !== ''
            ? ValidationState::tryFrom($input['state'])
            : null;

        $page = isset($input['page']) ? (int) $input['page'] : 1;
        if ($page < 1) {
            $page = 1;
        }

        return new self($country, $state, $page, $perPage);
    }
}
