<?php

declare(strict_types=1);

namespace Axon\Phonebook\Validation;

use Axon\Phonebook\Domain\Country;
use Axon\Phonebook\Domain\PhoneNumber;
use Axon\Phonebook\Domain\ValidationState;

/**
 * Classifies a raw phone string into a {@see PhoneNumber} value object.
 *
 * Two-step process:
 *   1. Extract the dial code from the leading "(NNN)" prefix to identify the country.
 *   2. Run the country-specific regex from {@see Country::validationPattern()}.
 *
 * Numbers that don't match a known dial code are returned as Invalid with a
 * null country, so the UI can still render them in an "Unknown" row.
 */
final class PhoneNumberValidator
{
    private const DIAL_CODE_PATTERN = '/^\((\d+)\)\s*(.*)$/';

    public function classify(string $rawPhone): PhoneNumber
    {
        $rawPhone = trim($rawPhone);

        if (preg_match(self::DIAL_CODE_PATTERN, $rawPhone, $matches) !== 1) {
            return new PhoneNumber($rawPhone, null, ValidationState::Invalid, $rawPhone);
        }

        $country     = Country::fromDialDigits($matches[1]);
        $localNumber = $matches[2];

        if ($country === null) {
            return new PhoneNumber($rawPhone, null, ValidationState::Invalid, $localNumber);
        }

        $state = preg_match($country->validationPattern(), $rawPhone) === 1
            ? ValidationState::Valid
            : ValidationState::Invalid;

        return new PhoneNumber($rawPhone, $country, $state, $localNumber);
    }
}
