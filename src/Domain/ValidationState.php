<?php

declare(strict_types=1);

namespace Axon\Phonebook\Domain;

/**
 * The state of a phone number after validation.
 *
 * Backing values are the URL/query forms ("valid"/"invalid"); the short labels
 * (OK/NOK) match the design mockup.
 */
enum ValidationState: string
{
    case Valid   = 'valid';
    case Invalid = 'invalid';

    public function label(): string
    {
        return $this === self::Valid ? 'OK' : 'NOK';
    }

    public function isValid(): bool
    {
        return $this === self::Valid;
    }
}
