<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Core\Support\AppDate;

dataset('parseable date-bearing formats', [
    'iso', 'isoDateTime',
    'dateFull', 'dateLong', 'dateMedium', 'dateShort',
    'dateTimeFull', 'dateTimeLong', 'dateTimeMedium', 'dateTimeShort',
]);

test('parse(format($x, $key)) round-trips at day resolution, for every parseable format', function (string $key): void {
    $original = CarbonImmutable::parse('2026-08-13 21:45:30', 'UTC');

    $formatted = AppDate::format($original, $key);
    $parsed = AppDate::parse($formatted);

    expect(AppDate::iso($parsed))->toBe(AppDate::iso($original));
})->with('parseable date-bearing formats');

test('parse() disambiguates ISO (Y-m-d) from dateShort (d/m/Y) correctly', function (): void {
    expect(AppDate::iso(AppDate::parse('2026-08-13')))->toBe('2026-08-13')
        ->and(AppDate::iso(AppDate::parse('13/08/2026')))->toBe('2026-08-13');
});

test('parse() accepts the raw HTML5 datetime-local forms too', function (): void {
    expect(AppDate::iso(AppDate::parse('2026-08-13T15:45')))->toBe('2026-08-13')
        ->and(AppDate::iso(AppDate::parse('2026-08-13T15:45:30')))->toBe('2026-08-13')
        ->and(AppDate::iso(AppDate::parse('2026-08-13 15:45:30')))->toBe('2026-08-13');
});

test('parse() throws for input matching no known format', function (): void {
    AppDate::parse('not a date');
})->throws(InvalidArgumentException::class);

test('parse() throws for an empty string', function (): void {
    AppDate::parse('   ');
})->throws(InvalidArgumentException::class);

test('parse() interprets its input as Alberta local time, not UTC', function (): void {
    // '3:45pm' on 2026-08-13 in Alberta (MDT, UTC-6) is 21:45 UTC.
    $parsed = AppDate::parse('13 Aug 2026, 3:45pm');

    expect($parsed->utc()->format('Y-m-d H:i'))->toBe('2026-08-13 21:45');
});
