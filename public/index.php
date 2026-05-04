<?php

declare(strict_types=1);

use Axon\Phonebook\Application\PhoneNumberLister;
use Axon\Phonebook\Http\PhoneNumberController;
use Axon\Phonebook\Http\Request;
use Axon\Phonebook\Persistence\CustomerRepository;
use Axon\Phonebook\Persistence\Database;
use Axon\Phonebook\Validation\PhoneNumberValidator;
use Axon\Phonebook\View\Renderer;

require dirname(__DIR__) . '/vendor/autoload.php';

$dbPath = getenv('AXON_DB_PATH') ?: dirname(__DIR__) . '/sample.db';

$controller = new PhoneNumberController(
    lister: new PhoneNumberLister(
        customers: new CustomerRepository(Database::connect($dbPath)),
        validator: new PhoneNumberValidator(),
    ),
    renderer: new Renderer(dirname(__DIR__) . '/templates'),
);

echo $controller->index(Request::fromGlobals());
