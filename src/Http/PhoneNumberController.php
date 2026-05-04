<?php

declare(strict_types=1);

namespace Axon\Phonebook\Http;

use Axon\Phonebook\Application\ListPhoneNumbersQuery;
use Axon\Phonebook\Application\PhoneNumberLister;
use Axon\Phonebook\Domain\Country;
use Axon\Phonebook\Domain\ValidationState;
use Axon\Phonebook\View\Renderer;

/**
 * HTTP controller for the single-page phone-number listing.
 */
final class PhoneNumberController
{
    public function __construct(
        private readonly PhoneNumberLister $lister,
        private readonly Renderer $renderer,
    ) {
    }

    public function index(Request $request): string
    {
        $query  = ListPhoneNumbersQuery::fromInput($request->query());
        $result = $this->lister->list($query);

        return $this->renderer->render('list', [
            'result'    => $result,
            'query'     => $query,
            'countries' => Country::cases(),
            'states'    => ValidationState::cases(),
        ]);
    }
}
