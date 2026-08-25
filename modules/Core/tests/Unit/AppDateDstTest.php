<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Core\Support\AppDate;

afterEach(function (): void {
    config(['core.business_day_start_offset' => '00:00']);
});

test('spring forward: March 8 2026 (2am-3am does not exist) is a 23-hour local day', function (): void {
    [$start, $end] = AppDate::rangeForLocalDay('2026-03-08');

    expect($start->diffInHours($end))->toBe(23.0)
        ->and(AppDate::localDayLengthInHours('2026-03-08'))->toBe(23)
        ->and(AppDate::isDstTransitionDay('2026-03-08'))->toBeTrue()
        ->and(AppDate::isDstTransitionDay('2026-03-09'))->toBeFalse();
});

test('spring forward: adjacent day ranges are exactly contiguous, nothing double-counted or dropped', function (): void {
    [, $mar7End] = AppDate::rangeForLocalDay('2026-03-07');
    [$mar8Start, $mar8End] = AppDate::rangeForLocalDay('2026-03-08');
    [$mar9Start] = AppDate::rangeForLocalDay('2026-03-09');

    expect($mar7End->equalTo($mar8Start))->toBeTrue()
        ->and($mar8End->equalTo($mar9Start))->toBeTrue();
});

test('fall back: November 1 2026 (1am-2am happens twice) is a 25-hour local day', function (): void {
    [$start, $end] = AppDate::rangeForLocalDay('2026-11-01');

    expect($start->diffInHours($end))->toBe(25.0)
        ->and(AppDate::localDayLengthInHours('2026-11-01'))->toBe(25)
        ->and(AppDate::isDstTransitionDay('2026-11-01'))->toBeTrue()
        ->and(AppDate::isDstTransitionDay('2026-10-31'))->toBeFalse();
});

test('fall back: adjacent day ranges are exactly contiguous, nothing double-counted or dropped', function (): void {
    [, $oct31End] = AppDate::rangeForLocalDay('2026-10-31');
    [$nov1Start, $nov1End] = AppDate::rangeForLocalDay('2026-11-01');
    [$nov2Start] = AppDate::rangeForLocalDay('2026-11-02');

    expect($oct31End->equalTo($nov1Start))->toBeTrue()
        ->and($nov1End->equalTo($nov2Start))->toBeTrue();
});

test('a 4am transaction with a 6am cutover belongs to the previous business day', function (): void {
    config(['core.business_day_start_offset' => '06:00']);

    // 2026-08-13 04:00:00 is already Alberta local — no UTC layer to
    // convert out of, storage and display are the same zone.
    $instant = '2026-08-13 04:00:00';

    expect(AppDate::businessDateFor($instant))->toBe('2026-08-12');

    [$start, $end] = AppDate::rangeForBusinessDay('2026-08-12');
    $localInstant = CarbonImmutable::parse($instant, config('core.timezone'));

    expect($localInstant->greaterThanOrEqualTo($start))->toBeTrue()
        ->and($localInstant->lessThan($end))->toBeTrue();
});

test('a 6am-cutover business day still comes out DST-correct when the transition falls inside its window', function (): void {
    config(['core.business_day_start_offset' => '06:00']);

    // The Nov 1 2026 fall-back (1am-2am repeats) happens before the 6am
    // cutover, so it falls inside the business day that *starts* Oct 31
    // 06:00 local — that business day's span should be 25 hours.
    [$start, $end] = AppDate::rangeForBusinessDay('2026-10-31');

    expect($start->diffInHours($end))->toBe(25.0);
});
