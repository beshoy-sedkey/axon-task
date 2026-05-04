<?php

declare(strict_types=1);

namespace Axon\Phonebook\Domain;

/**
 * Immutable representation of a categorized phone number.
 *
 * A PhoneNumber always knows its raw form and validation state. The country
 * may be null when the dial code prefix doesn't match any supported country —
 * in that case the state is necessarily Invalid.
 */
final class PhoneNumber
{
    public function __construct(
        public readonly string $rawPhone,
        public readonly ?Country $country,
        public readonly ValidationState $state,
        public readonly string $localNumber,
    ) {
    }

    public function countryName(): string
    {
        return $this->country?->displayName() ?? 'Unknown';
    }

    public function dialCode(): string
    {
        return $this->country?->dialCode() ?? '-';
    }
}
