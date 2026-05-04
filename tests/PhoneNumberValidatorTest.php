<?php

declare(strict_types=1);

namespace Axon\Phonebook\Tests;

use Axon\Phonebook\Domain\Country;
use Axon\Phonebook\Domain\ValidationState;
use Axon\Phonebook\Validation\PhoneNumberValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PhoneNumberValidatorTest extends TestCase
{
    private PhoneNumberValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new PhoneNumberValidator();
    }

    #[DataProvider('validNumbersProvider')]
    public function testRecognizesValidNumbers(string $raw, Country $expectedCountry): void
    {
        $phone = $this->validator->classify($raw);

        $this->assertSame($expectedCountry, $phone->country);
        $this->assertSame(ValidationState::Valid, $phone->state);
    }

    /**
     * @return array<string,array{string,Country}>
     */
    public static function validNumbersProvider(): array
    {
        return [
            'Cameroon — 9 digits starting with 6' => ['(237) 697151594', Country::Cameroon],
            'Cameroon — 8 digits starting with 2' => ['(237) 22345678', Country::Cameroon],
            'Ethiopia — 9 digits starting with 9'  => ['(251) 911203317', Country::Ethiopia],
            'Ethiopia — 9 digits starting with 1'  => ['(251) 123456789', Country::Ethiopia],
            'Morocco  — 9 digits starting with 6'  => ['(212) 698054317', Country::Morocco],
            'Mozambique — 9 digits starting with 8'=> ['(258) 847651504', Country::Mozambique],
            'Mozambique — 8 digits starting with 2'=> ['(258) 21123456', Country::Mozambique],
            'Uganda   — exactly 9 digits'          => ['(256) 775069443', Country::Uganda],
        ];
    }

    #[DataProvider('invalidNumbersProvider')]
    public function testRejectsInvalidNumbers(string $raw, ?Country $expectedCountry): void
    {
        $phone = $this->validator->classify($raw);

        $this->assertSame($expectedCountry, $phone->country);
        $this->assertSame(ValidationState::Invalid, $phone->state);
    }

    /**
     * @return array<string,array{string,?Country}>
     */
    public static function invalidNumbersProvider(): array
    {
        return [
            'Cameroon — wrong leading digit'      => ['(237) 712345678', Country::Cameroon],
            'Cameroon — letter in body'           => ['(237) 6A0311634', Country::Cameroon],
            'Cameroon — too long'                 => ['(237) 6780009592', Country::Cameroon],
            'Ethiopia — leading 6 (not in 1-5,9)' => ['(251) 612345678', Country::Ethiopia],
            'Morocco  — too long'                 => ['(212) 6007989253', Country::Morocco],
            'Mozambique — leading 0'              => ['(258) 042423566', Country::Mozambique],
            'Uganda   — too short'                => ['(256) 12345678',  Country::Uganda],
            'Uganda   — too long'                 => ['(256) 7734127498', Country::Uganda],
            'Unknown country code'                => ['(999) 12345678', null],
            'Garbage input'                       => ['not a phone', null],
        ];
    }

    public function testExtractsLocalNumberAndDialCode(): void
    {
        $phone = $this->validator->classify('(212) 698054317');

        $this->assertSame('698054317', $phone->localNumber);
        $this->assertSame('+212', $phone->dialCode());
        $this->assertSame('Morocco', $phone->countryName());
    }

    public function testUnknownPrefixIsCategorisedAsUnknownInvalid(): void
    {
        $phone = $this->validator->classify('(999) 12345678');

        $this->assertNull($phone->country);
        $this->assertSame('Unknown', $phone->countryName());
        $this->assertSame('-', $phone->dialCode());
        $this->assertSame(ValidationState::Invalid, $phone->state);
    }
}
