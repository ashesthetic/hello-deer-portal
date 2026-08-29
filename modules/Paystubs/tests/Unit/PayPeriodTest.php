<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Paystubs\ValueObjects\PayPeriod;

// --- Worked examples from the brief, verbatim -----------------------------

test('22 Feb 2026 pay date covers 1-15 Feb 2026', function (): void {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-02-22'));

    expect($period->periodStart->toDateString())->toBe('2026-02-01')
        ->and($period->periodEnd->toDateString())->toBe('2026-02-15')
        ->and($period->taxYear)->toBe(2026);
});

test('7 Mar 2026 pay date covers 16-28 Feb 2026', function (): void {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-03-07'));

    expect($period->periodStart->toDateString())->toBe('2026-02-16')
        ->and($period->periodEnd->toDateString())->toBe('2026-02-28')
        ->and($period->taxYear)->toBe(2026);
});

test('7 Mar 2028 pay date covers 16-29 Feb 2028, a leap year', function (): void {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2028-03-07'));

    expect($period->periodStart->toDateString())->toBe('2028-02-16')
        ->and($period->periodEnd->toDateString())->toBe('2028-02-29')
        ->and($period->taxYear)->toBe(2028);
});

test('7 Jan 2027 pay date covers 16-31 Dec 2026, crossing the year boundary', function (): void {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2027-01-07'));

    expect($period->periodStart->toDateString())->toBe('2026-12-16')
        ->and($period->periodEnd->toDateString())->toBe('2026-12-31')
        // The pay date's own year is the tax year, not the period's.
        ->and($period->taxYear)->toBe(2027);
});

test('22 Dec 2026 pay date covers 1-15 Dec 2026', function (): void {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-12-22'));

    expect($period->periodStart->toDateString())->toBe('2026-12-01')
        ->and($period->periodEnd->toDateString())->toBe('2026-12-15')
        ->and($period->taxYear)->toBe(2026);
});

// --- Every end-of-month length (28/29/30/31), via the 7th-of-next-month path ---

test('7th pay date resolves every month length correctly', function (string $payDate, string $expectedPeriodEnd) {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse($payDate));

    expect($period->periodEnd->toDateString())->toBe($expectedPeriodEnd);
})->with([
    'previous month has 31 days (Jan)' => ['2026-02-07', '2026-01-31'],
    'previous month has 30 days (Apr)' => ['2026-05-07', '2026-04-30'],
    'previous month has 28 days (Feb, non-leap)' => ['2026-03-07', '2026-02-28'],
    'previous month has 29 days (Feb, leap)' => ['2028-03-07', '2028-02-29'],
]);

// --- Pay date validation -----------------------------------------------

test('a pay date that is neither the 7th nor the 22nd throws', function (): void {
    PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-02-15'));
})->throws(InvalidArgumentException::class);

test('a period start that is neither the 1st nor the 16th throws', function (): void {
    PayPeriod::periodToPayDate(CarbonImmutable::parse('2026-02-10'));
})->throws(InvalidArgumentException::class);

// --- periodToPayDate() is the true inverse of payDateToPeriod() --------

test('periodToPayDate() round-trips payDateToPeriod() for every worked example', function (string $payDate) {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse($payDate));

    expect(PayPeriod::periodToPayDate($period->periodStart)->toDateString())->toBe($payDate);
})->with([
    '2026-02-22',
    '2026-03-07',
    '2028-03-07',
    '2027-01-07',
    '2026-12-22',
]);

test('periodToPayDate() crosses the year boundary forward, mirroring payDateToPeriod()', function (): void {
    expect(PayPeriod::periodToPayDate(CarbonImmutable::parse('2026-12-16'))->toDateString())
        ->toBe('2027-01-07');
});

// --- periodNumber: 1-24, derived from the pay date, never a counter ----

test('periodNumber runs 1 through 24 across a full tax year, in pay-date order', function (): void {
    $numbers = [];

    foreach (PayPeriod::payDatesBetween(
        CarbonImmutable::parse('2026-01-01'),
        CarbonImmutable::parse('2026-12-31'),
    ) as $payDate) {
        $numbers[] = PayPeriod::payDateToPeriod($payDate)->periodNumber;
    }

    expect($numbers)->toBe(range(1, 24));
});

test('periodNumber worked examples', function (string $payDate, int $expected) {
    expect(PayPeriod::payDateToPeriod(CarbonImmutable::parse($payDate))->periodNumber)->toBe($expected);
})->with([
    ['2026-01-07', 1],
    ['2026-01-22', 2],
    ['2026-02-22', 4],
    ['2026-12-07', 23],
    ['2026-12-22', 24],
]);

// --- payDatesBetween(): the iterator -------------------------------------

test('payDatesBetween() yields exactly 24 pay dates for a full tax year', function (): void {
    $dates = iterator_to_array(PayPeriod::payDatesBetween(
        CarbonImmutable::parse('2026-01-01'),
        CarbonImmutable::parse('2026-12-31'),
    ));

    expect($dates)->toHaveCount(24)
        ->and($dates[0]->toDateString())->toBe('2026-01-07')
        ->and($dates[23]->toDateString())->toBe('2026-12-22');
});

test('payDatesBetween() is inclusive of both endpoints exactly on a pay date', function (): void {
    $dates = iterator_to_array(PayPeriod::payDatesBetween(
        CarbonImmutable::parse('2026-03-07'),
        CarbonImmutable::parse('2026-03-22'),
    ));

    expect($dates)->toHaveCount(2)
        ->and($dates[0]->toDateString())->toBe('2026-03-07')
        ->and($dates[1]->toDateString())->toBe('2026-03-22');
});

test('payDatesBetween() excludes dates just outside the range', function (): void {
    $dates = iterator_to_array(PayPeriod::payDatesBetween(
        CarbonImmutable::parse('2026-03-08'),
        CarbonImmutable::parse('2026-03-21'),
    ));

    expect($dates)->toHaveCount(0);
});

test('payDatesBetween() crosses a year boundary correctly', function (): void {
    $dates = iterator_to_array(PayPeriod::payDatesBetween(
        CarbonImmutable::parse('2026-12-01'),
        CarbonImmutable::parse('2027-01-31'),
    ));

    expect($dates)->toHaveCount(4)
        ->and(array_map(fn (CarbonImmutable $d): string => $d->toDateString(), $dates))
        ->toBe(['2026-12-07', '2026-12-22', '2027-01-07', '2027-01-22']);
});

test('payDatesBetween() returns nothing when start is after end', function (): void {
    $dates = iterator_to_array(PayPeriod::payDatesBetween(
        CarbonImmutable::parse('2026-06-01'),
        CarbonImmutable::parse('2026-01-01'),
    ));

    expect($dates)->toHaveCount(0);
});

// --- equals() -------------------------------------------------------------

test('equals() compares by pay date only', function (): void {
    $a = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-02-22'));
    $b = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-02-22 15:00:00'));
    $c = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-03-07'));

    expect($a->equals($b))->toBeTrue()
        ->and($a->equals($c))->toBeFalse();
});

// --- Dates as dates, not timestamps ---------------------------------------

test('a pay date passed with a time component does not shift the resolved period', function (): void {
    $period = PayPeriod::payDateToPeriod(CarbonImmutable::parse('2026-02-22 23:59:59'));

    expect($period->periodStart->toDateString())->toBe('2026-02-01')
        ->and($period->periodEnd->toDateString())->toBe('2026-02-15')
        ->and($period->payDate->toDateString())->toBe('2026-02-22')
        ->and($period->payDate->format('H:i:s'))->toBe('00:00:00');
});
