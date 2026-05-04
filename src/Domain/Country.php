<?php

declare(strict_types=1);

namespace Axon\Phonebook\Domain;

/**
 * Supported countries.
 *
 * The enum value is a URL-friendly slug (used in query strings and forms).
 * Each case carries its dial code and the validation pattern documented in the
 * exercise brief, so the domain layer is the single source of truth for what
 * "valid" means per country.
 */
enum Country: string
{
    case Cameroon   = 'cameroon';
    case Ethiopia   = 'ethiopia';
    case Morocco    = 'morocco';
    case Mozambique = 'mozambique';
    case Uganda     = 'uganda';

    public function displayName(): string
    {
        return ucfirst($this->value);
    }

    /**
     * Dial code in international format (e.g. "+237").
     */
    public function dialCode(): string
    {
        return '+' . $this->dialDigits();
    }

    /**
     * Bare dial digits (e.g. "237"). Useful for parsing raw phone strings.
     */
    public function dialDigits(): string
    {
        return match ($this) {
            self::Cameroon   => '237',
            self::Ethiopia   => '251',
            self::Morocco    => '212',
            self::Mozambique => '258',
            self::Uganda     => '256',
        };
    }

    /**
     * PCRE pattern (delimited and anchored) for the country's local number.
     * Patterns are taken verbatim from the exercise brief and anchored on
     * both ends to prevent partial matches.
     */
    public function validationPattern(): string
    {
        return match ($this) {
            self::Cameroon   => '/^\(237\) ?[2368]\d{7,8}$/',
            self::Ethiopia   => '/^\(251\) ?[1-59]\d{8}$/',
            self::Morocco    => '/^\(212\) ?[5-9]\d{8}$/',
            self::Mozambique => '/^\(258\) ?[28]\d{7,8}$/',
            self::Uganda     => '/^\(256\) ?\d{9}$/',
        };
    }

    /**
     * Resolve a country from raw dial digits (e.g. "237" -> Cameroon).
     * Returns null when the digits don't match a supported country.
     */
    public static function fromDialDigits(string $digits): ?self
    {
        foreach (self::cases() as $country) {
            if ($country->dialDigits() === $digits) {
                return $country;
            }
        }
        return null;
    }
}
