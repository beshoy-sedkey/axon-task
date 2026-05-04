<?php

declare(strict_types=1);

namespace Axon\Phonebook\Application;

use Axon\Phonebook\Domain\PhoneNumber;
use Axon\Phonebook\Persistence\CustomerRepository;
use Axon\Phonebook\Validation\PhoneNumberValidator;

/**
 * Application service: classify customer phones, apply filters, paginate.
 *
 * Country filtering is delegated to the repository (SQL-side); state filtering
 * happens here because validity is a domain-layer concept derived from regex.
 *
 * For larger datasets we would persist `is_valid` on insert/update so the
 * state filter could move to SQL; with 41 rows that's not a useful complexity.
 */
final class PhoneNumberLister
{
    public function __construct(
        private readonly CustomerRepository $customers,
        private readonly PhoneNumberValidator $validator,
    ) {
    }

    /**
     * @return PaginatedResult<PhoneNumber>
     */
    public function list(ListPhoneNumbersQuery $query): PaginatedResult
    {
        $rows = $this->customers->findAll($query->country);

        $phoneNumbers = [];
        foreach ($rows as $row) {
            $phoneNumbers[] = $this->validator->classify($row->phone);
        }

        if ($query->state !== null) {
            $phoneNumbers = array_values(array_filter(
                $phoneNumbers,
                static fn (PhoneNumber $p): bool => $p->state === $query->state,
            ));
        }

        $total  = count($phoneNumbers);
        $offset = ($query->page - 1) * $query->perPage;
        $slice  = array_slice($phoneNumbers, $offset, $query->perPage);

        return new PaginatedResult($slice, $total, $query->page, $query->perPage);
    }
}
