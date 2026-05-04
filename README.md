# Axon Phonebook — Recruitment Exercise

Single-page PHP application that lists country phone numbers from a SQLite database, classifies each as **valid** / **invalid** per the country-specific regex provided in the brief, and offers server-side filtering and pagination.

No external phone-validation libraries (per the brief) and no client-side JS framework — pages are rendered with native PHP templates.

## What you see

A single page with two filter dropdowns and a paginated table that categorises every phone number by:

| Column       | Source                                                       |
|--------------|--------------------------------------------------------------|
| Country      | Resolved from the `(NNN)` dial-code prefix                   |
| State        | `OK` / `NOK` based on the country's regex                    |
| Country code | The `+NNN` form of the dial code                             |
| Phone num.   | The local part of the number (everything after `(NNN) `)     |

Mirrors the mockup in the brief.

---

## Requirements

- PHP **8.1+** (the project uses enums, readonly properties, and named arguments)
- `pdo_sqlite` extension
- [Composer](https://getcomposer.org)
- *(optional, for one-shot run)* Docker

---

## Quick start

### Option 1 — Docker (no local PHP needed)

```bash
# install dependencies (uses the composer image)
docker run --rm -v "$PWD":/app -w /app composer:2 composer install

# run the test suite
docker run --rm -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpunit --testdox

# start the dev server on http://localhost:8088
docker run --rm -p 8088:8000 -v "$PWD":/app -w /app php:8.3-cli \
    php -S 0.0.0.0:8000 -t public
```

### Option 2 — Local PHP

```bash
composer install

# run tests
composer test

# start the dev server on http://localhost:8000
composer serve
```

Then open <http://localhost:8000> (or `:8088` for the Docker version).

---

## Usage

The page shows all phone numbers in the database, paginated 10 per page, and supports:

- **Country filter** — dropdown listing the five supported countries.
- **State filter** — `valid` / `invalid` (regex-based).
- **Pagination** — Prev / Next links that preserve active filters.

URL examples:

- `/?country=morocco&state=valid` — only valid Moroccan numbers.
- `/?state=invalid&page=2` — second page of all invalid numbers.

Unknown values in the URL are silently ignored — the page never errors on hand-edited query strings.

---

## Architecture

The code is organised in classic layers, with strict one-way dependencies (presentation → application → domain → persistence ← application):

```
src/
├── Domain/
│   ├── Country.php            # enum: name, dial code, validation regex (single source of truth)
│   ├── ValidationState.php    # enum: Valid / Invalid (with OK/NOK label)
│   └── PhoneNumber.php        # immutable value object
├── Validation/
│   └── PhoneNumberValidator.php  # raw string -> categorised PhoneNumber
├── Persistence/
│   ├── Database.php           # PDO factory (sqlite)
│   ├── CustomerRow.php        # storage-shape DTO
│   └── CustomerRepository.php # SQL-side country filter via LIKE
├── Application/
│   ├── ListPhoneNumbersQuery.php # filter/pagination input (built from HTTP)
│   ├── PaginatedResult.php       # generic page envelope
│   └── PhoneNumberLister.php     # orchestrates: fetch → classify → filter → paginate
├── Http/
│   ├── Request.php
│   └── PhoneNumberController.php
└── View/
    └── Renderer.php           # tiny native-PHP template engine (with HTML escape helper)
templates/
└── list.php                   # the single page
public/
└── index.php                  # front controller, wires dependencies
```

### Design notes

- **Country regex lives in the `Country` enum.** The exercise's regexes are domain knowledge, not configuration, so they belong with the country definition rather than in a separate map. Adding a country is a single enum case + two `match` arms.
- **Country filtering is pushed to SQL** (`WHERE phone LIKE '(NNN)%'`); state filtering is done in PHP because validity is regex-based and SQLite has no portable `REGEXP`. With 41 rows this is trivially fast. For a much larger dataset we would denormalise an `is_valid` column at insert/update time so both filters could move to SQL.
- **`PhoneNumber` always carries a state**, even for unknown country prefixes (state = Invalid, country = null). The UI shows these as `Unknown / NOK / -`. The page never throws on bad data.
- **Constructor injection everywhere**, all classes `final`, all properties `readonly`. No service locator, no globals leaking past `Request::fromGlobals()`.
- **HTML escaping** goes through `Renderer::e()`. There is no path in the templates that emits untrusted data without escaping.

---

## Tests

PHPUnit covers two seams:

- `PhoneNumberValidatorTest` — table-driven coverage of the five country regexes (valid + invalid cases per country, plus unknown prefixes and garbage input).
- `PhoneNumberListerTest` — full integration through an in-memory SQLite DB, exercising country/state filters and pagination boundaries.

```bash
composer test
# or:  vendor/bin/phpunit --testdox
```

26 tests, 72 assertions, ~10 ms.

---

## File layout summary

```
.
├── composer.json
├── phpunit.xml
├── public/index.php           # front controller
├── sample.db                  # provided SQLite database
├── src/                       # application code (PSR-4: Axon\Phonebook\)
├── templates/list.php         # the single page
└── tests/                     # PHPUnit tests
```
