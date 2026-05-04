<?php

declare(strict_types=1);

use Axon\Phonebook\Application\ListPhoneNumbersQuery;
use Axon\Phonebook\Application\PaginatedResult;
use Axon\Phonebook\Domain\Country;
use Axon\Phonebook\Domain\PhoneNumber;
use Axon\Phonebook\Domain\ValidationState;
use Axon\Phonebook\View\Renderer;

/**
 * @var PaginatedResult<PhoneNumber>      $result
 * @var ListPhoneNumbersQuery             $query
 * @var list<Country>                     $countries
 * @var list<ValidationState>             $states
 */

$pageUrl = static function (int $page) use ($query): string {
    $params = array_filter([
        'country' => $query->country?->value,
        'state'   => $query->state?->value,
        'page'    => $page > 1 ? $page : null,
    ], static fn ($v): bool => $v !== null);
    return $params === [] ? '/' : '/?' . http_build_query($params);
};

?><!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Phone numbers</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        :root { color-scheme: light; }
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            margin: 0; padding: 32px; background: #f6f7f9; color: #1f2937;
        }
        h1 { margin: 0 0 24px; font-weight: 600; letter-spacing: -0.5px; }
        form.filters {
            display: flex; gap: 12px; align-items: center; margin-bottom: 24px;
            flex-wrap: wrap;
        }
        form.filters select {
            padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 6px;
            background: #fff; font-size: 14px;
        }
        form.filters button {
            padding: 8px 16px; border: 0; border-radius: 6px;
            background: #2563eb; color: #fff; font-size: 14px; cursor: pointer;
        }
        form.filters a.clear {
            color: #6b7280; font-size: 14px; text-decoration: none;
        }
        form.filters a.clear:hover { text-decoration: underline; }
        table {
            width: 100%; border-collapse: collapse; background: #fff;
            border: 1px solid #e5e7eb; border-radius: 8px; overflow: hidden;
        }
        th, td {
            padding: 12px 16px; text-align: left; border-bottom: 1px solid #e5e7eb;
            font-size: 14px;
        }
        th { background: #f9fafb; font-weight: 600; color: #374151; }
        tr:last-child td { border-bottom: 0; }
        .state-ok  { color: #059669; font-weight: 600; }
        .state-nok { color: #dc2626; font-weight: 600; }
        .empty { padding: 32px; text-align: center; color: #6b7280; }
        nav.pagination {
            display: flex; justify-content: flex-end; gap: 8px;
            margin-top: 16px; align-items: center;
        }
        nav.pagination a, nav.pagination span {
            padding: 8px 14px; border-radius: 6px; font-size: 14px;
            text-decoration: none; border: 1px solid #d1d5db; background: #fff;
            color: #374151;
        }
        nav.pagination a:hover { background: #f3f4f6; }
        nav.pagination .disabled { opacity: 0.4; cursor: not-allowed; }
        nav.pagination .info { border: 0; background: transparent; color: #6b7280; }
    </style>
</head>
<body>
    <h1>Phone numbers</h1>

    <form class="filters" method="get" action="/">
        <select name="country">
            <option value="">Select country</option>
            <?php foreach ($countries as $c): ?>
                <option value="<?= Renderer::e($c->value) ?>"
                        <?= $query->country === $c ? 'selected' : '' ?>>
                    <?= Renderer::e($c->displayName()) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select name="state">
            <option value="">All phone numbers</option>
            <?php foreach ($states as $s): ?>
                <option value="<?= Renderer::e($s->value) ?>"
                        <?= $query->state === $s ? 'selected' : '' ?>>
                    <?= $s === ValidationState::Valid ? 'Valid phone numbers' : 'Invalid phone numbers' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Apply</button>
        <?php if ($query->country !== null || $query->state !== null): ?>
            <a class="clear" href="/">Clear filters</a>
        <?php endif; ?>
    </form>

    <?php if ($result->isEmpty()): ?>
        <div class="empty">No phone numbers match the selected filters.</div>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Country</th>
                    <th>State</th>
                    <th>Country code</th>
                    <th>Phone num.</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result->items as $phone): /** @var PhoneNumber $phone */ ?>
                    <tr>
                        <td><?= Renderer::e($phone->countryName()) ?></td>
                        <td class="<?= $phone->state->isValid() ? 'state-ok' : 'state-nok' ?>">
                            <?= Renderer::e($phone->state->label()) ?>
                        </td>
                        <td><?= Renderer::e($phone->dialCode()) ?></td>
                        <td><?= Renderer::e($phone->localNumber) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <nav class="pagination">
        <span class="info">
            Page <?= Renderer::e($result->page) ?> of <?= Renderer::e($result->totalPages()) ?>
            &middot; <?= Renderer::e($result->total) ?> total
        </span>
        <?php if ($result->hasPrevious()): ?>
            <a href="<?= Renderer::e($pageUrl($result->page - 1)) ?>">&larr; Prev</a>
        <?php else: ?>
            <span class="disabled">&larr; Prev</span>
        <?php endif; ?>
        <?php if ($result->hasNext()): ?>
            <a href="<?= Renderer::e($pageUrl($result->page + 1)) ?>">Next &rarr;</a>
        <?php else: ?>
            <span class="disabled">Next &rarr;</span>
        <?php endif; ?>
    </nav>
</body>
</html>
