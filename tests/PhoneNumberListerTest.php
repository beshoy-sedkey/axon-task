<?php

declare(strict_types=1);

namespace Axon\Phonebook\Tests;

use Axon\Phonebook\Application\ListPhoneNumbersQuery;
use Axon\Phonebook\Application\PhoneNumberLister;
use Axon\Phonebook\Domain\Country;
use Axon\Phonebook\Domain\ValidationState;
use Axon\Phonebook\Persistence\CustomerRepository;
use Axon\Phonebook\Persistence\Database;
use Axon\Phonebook\Validation\PhoneNumberValidator;
use PDO;
use PHPUnit\Framework\TestCase;

final class PhoneNumberListerTest extends TestCase
{
    private PDO $pdo;
    private PhoneNumberLister $lister;

    protected function setUp(): void
    {
        $this->pdo = Database::connect(':memory:');
        $this->pdo->exec('CREATE TABLE customer (id INTEGER PRIMARY KEY, name TEXT, phone TEXT)');

        $insert = $this->pdo->prepare('INSERT INTO customer (id, name, phone) VALUES (?, ?, ?)');
        $fixtures = [
            // Morocco: 3 valid, 1 invalid
            [1,  'A', '(212) 698054317'],   // valid
            [2,  'B', '(212) 691933626'],   // valid
            [3,  'C', '(212) 633963130'],   // valid
            [4,  'D', '(212) 6007989253'],  // invalid (too long)

            // Cameroon: 1 valid, 2 invalid
            [5,  'E', '(237) 697151594'],   // valid
            [6,  'F', '(237) 6A0311634'],   // invalid (letter)
            [7,  'G', '(237) 6780009592'],  // invalid (too long)

            // Uganda: 1 valid
            [8,  'H', '(256) 775069443'],   // valid
        ];
        foreach ($fixtures as $row) {
            $insert->execute($row);
        }

        $this->lister = new PhoneNumberLister(
            new CustomerRepository($this->pdo),
            new PhoneNumberValidator(),
        );
    }

    public function testListsAllNumbersWhenNoFilters(): void
    {
        $result = $this->lister->list(new ListPhoneNumbersQuery(null, null, 1, 100));

        $this->assertSame(8, $result->total);
        $this->assertCount(8, $result->items);
    }

    public function testFiltersByCountry(): void
    {
        $result = $this->lister->list(
            new ListPhoneNumbersQuery(Country::Morocco, null, 1, 100),
        );

        $this->assertSame(4, $result->total);
        foreach ($result->items as $item) {
            $this->assertSame(Country::Morocco, $item->country);
        }
    }

    public function testFiltersByValidState(): void
    {
        $result = $this->lister->list(
            new ListPhoneNumbersQuery(null, ValidationState::Valid, 1, 100),
        );

        // 3 Moroccan + 1 Cameroonian + 1 Ugandan = 5 valid
        $this->assertSame(5, $result->total);
        foreach ($result->items as $item) {
            $this->assertSame(ValidationState::Valid, $item->state);
        }
    }

    public function testFiltersByCountryAndState(): void
    {
        $result = $this->lister->list(
            new ListPhoneNumbersQuery(Country::Cameroon, ValidationState::Invalid, 1, 100),
        );

        $this->assertSame(2, $result->total);
        foreach ($result->items as $item) {
            $this->assertSame(Country::Cameroon, $item->country);
            $this->assertSame(ValidationState::Invalid, $item->state);
        }
    }

    public function testPaginatesResults(): void
    {
        $page1 = $this->lister->list(new ListPhoneNumbersQuery(null, null, 1, 3));
        $page2 = $this->lister->list(new ListPhoneNumbersQuery(null, null, 2, 3));
        $page3 = $this->lister->list(new ListPhoneNumbersQuery(null, null, 3, 3));

        $this->assertSame(8, $page1->total);
        $this->assertCount(3, $page1->items);
        $this->assertCount(3, $page2->items);
        $this->assertCount(2, $page3->items);

        $this->assertTrue($page1->hasNext());
        $this->assertFalse($page1->hasPrevious());
        $this->assertFalse($page3->hasNext());
        $this->assertTrue($page3->hasPrevious());

        // Pages must contain disjoint sets of items.
        $ids = static fn (array $items): array => array_map(static fn ($p) => $p->rawPhone, $items);
        $this->assertSame(
            [],
            array_intersect($ids($page1->items), $ids($page2->items), $ids($page3->items)),
        );
    }

    public function testPageBeyondLastReturnsEmpty(): void
    {
        $result = $this->lister->list(new ListPhoneNumbersQuery(null, null, 99, 10));

        $this->assertTrue($result->isEmpty());
        $this->assertSame(8, $result->total);
    }
}
