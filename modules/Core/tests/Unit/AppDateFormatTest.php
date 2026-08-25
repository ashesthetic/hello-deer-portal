<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Modules\Core\Support\AppDate;

// 2026-08-13 15:45:30 — the fixture instant used throughout, expressed
// directly as Alberta local time (storage and display are the same
// zone; there is no conversion for a display method to undo).
const FIXTURE = '2026-08-13 15:45:30';

dataset('formats', [
    'time' => ['time', '3:45pm'],
    'timeWithSeconds' => ['timeWithSeconds', '3:45:30pm'],
    'time24' => ['time24', '15:45'],
    // Note: 2026-08-13 is actually a Thursday (the spec's own example
    // table said "Monday" — a factual error in the sample, not in the
    // format string 'l'/'D', which is verified correct here against
    // the real calendar).
    'dateFull' => ['dateFull', 'Thursday, 13 August 2026'],
    'dateLong' => ['dateLong', '13 August 2026'],
    'dateMedium' => ['dateMedium', '13 Aug 2026'],
    'dateShort' => ['dateShort', '13/08/2026'],
    'iso' => ['iso', '2026-08-13'],
    'dayMonth' => ['dayMonth', '13 Aug'],
    'dayMonthLong' => ['dayMonthLong', '13 August'],
    'monthYear' => ['monthYear', 'August 2026'],
    'monthYearShort' => ['monthYearShort', 'Aug 2026'],
    'weekday' => ['weekday', 'Thursday'],
    'weekdayShort' => ['weekdayShort', 'Thu'],
    'dateTimeFull' => ['dateTimeFull', 'Thursday, 13 August 2026 at 3:45pm'],
    'dateTimeLong' => ['dateTimeLong', '13 August 2026 at 3:45pm'],
    'dateTimeMedium' => ['dateTimeMedium', '13 Aug 2026, 3:45pm'],
    'dateTimeShort' => ['dateTimeShort', '13/08/2026 3:45pm'],
    'isoDateTime' => ['isoDateTime', '2026-08-13 15:45'],
]);

test('every format key, via both format() and its dedicated method, produces the exact documented output', function (string $key, string $expected): void {
    expect(AppDate::format(FIXTURE, $key))->toBe($expected)
        ->and(call_user_func([AppDate::class, $key], FIXTURE))->toBe($expected);
})->with('formats');

test('null returns the placeholder for every format key', function (string $key): void {
    expect(AppDate::format(null, $key))->toBe('—')
        ->and(call_user_func([AppDate::class, $key], null))->toBe('—');
})->with('formats');

test('format() throws on an unknown key rather than silently returning something', function (): void {
    AppDate::format(FIXTURE, 'not-a-real-key');
})->throws(InvalidArgumentException::class);

test('a DateTimeInterface input works the same as an equivalent local string', function (): void {
    $instant = CarbonImmutable::parse(FIXTURE, config('core.timezone'));

    expect(AppDate::dateTimeMedium($instant))->toBe('13 Aug 2026, 3:45pm');
});

test('null returns the placeholder for the composite methods too', function (): void {
    expect(AppDate::relative(null))->toBe('—')
        ->and(AppDate::smart(null))->toBe('—')
        ->and(AppDate::dateRange(null, FIXTURE))->toBe('—')
        ->and(AppDate::dateRange(FIXTURE, null))->toBe('—')
        ->and(AppDate::timeRange(null, FIXTURE))->toBe('—')
        ->and(AppDate::timeRange(FIXTURE, null))->toBe('—');
});

test('dateRange collapses a same-day, same-month, same-year, and cross-year range', function (): void {
    expect(AppDate::dateRange('2026-08-13 12:00:00', '2026-08-13 14:00:00'))->toBe('13 Aug 2026')
        ->and(AppDate::dateRange('2026-08-13 12:00:00', '2026-08-15 12:00:00'))->toBe('13 – 15 Aug 2026')
        ->and(AppDate::dateRange('2026-08-28 12:00:00', '2026-09-02 12:00:00'))->toBe('28 Aug – 2 Sep 2026')
        ->and(AppDate::dateRange('2026-08-13 12:00:00', '2027-01-02 12:00:00'))->toBe('13 Aug 2026 – 2 Jan 2027');
});

test('timeRange renders a shift-schedule range', function (): void {
    expect(AppDate::timeRange('2026-08-13 06:00:00', '2026-08-13 14:00:00'))->toBe('6:00am – 2:00pm');
});

test('smart() shows time-only for today, "Yesterday, ..." for yesterday, day+month for this year, and a full date otherwise', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse(FIXTURE, config('core.timezone')));

    expect(AppDate::smart('2026-08-13 15:45:30'))->toBe('3:45pm')
        ->and(AppDate::smart('2026-08-12 15:45:30'))->toBe('Yesterday, 3:45pm')
        ->and(AppDate::smart('2026-03-01 15:45:30'))->toBe('1 Mar, 3:45pm')
        ->and(AppDate::smart('2025-08-13 15:45:30'))->toBe('13 Aug 2025');

    CarbonImmutable::setTestNow();
});

test('duration renders d/h/m components, omitting zero components, except a true zero which renders "0m"', function (): void {
    expect(AppDate::duration(495))->toBe('8h 15m')
        ->and(AppDate::duration(45))->toBe('45m')
        ->and(AppDate::duration(1680))->toBe('1d 4h')
        ->and(AppDate::duration(0))->toBe('0m')
        ->and(AppDate::duration(-90))->toBe('-1h 30m')
        ->and(AppDate::duration(CarbonInterval::minutes(495)))->toBe('8h 15m');
});

test('relative() produces deterministic English text', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse(FIXTURE, config('core.timezone')));

    expect(AppDate::relative(CarbonImmutable::parse(FIXTURE, config('core.timezone'))->subHours(2)))->toBe('2 hours ago')
        ->and(AppDate::relative(CarbonImmutable::parse(FIXTURE, config('core.timezone'))->addDays(3)))->toBe('in 3 days');

    CarbonImmutable::setTestNow();
});
