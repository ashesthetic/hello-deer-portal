<?php

declare(strict_types=1);

use Modules\Employee\Models\ScheduleShift;

test('a 10pm-6:30am shift reports 8.5 hours and is detected as crossing midnight', function (): void {
    $shift = new ScheduleShift(['starts_at' => '22:00:00', 'ends_at' => '06:30:00']);

    expect($shift->crossesMidnight())->toBeTrue()
        ->and($shift->durationMinutes())->toBe(510)
        ->and($shift->formatRange())->toBe('10:00pm – 6:30am');
});

test('a normal same-day shift does not cross midnight', function (): void {
    $shift = new ScheduleShift(['starts_at' => '09:00:00', 'ends_at' => '17:00:00']);

    expect($shift->crossesMidnight())->toBeFalse()
        ->and($shift->durationMinutes())->toBe(480)
        ->and($shift->formatRange())->toBe('9:00am – 5:00pm');
});

test('equal starts_at and ends_at count as a full 24-hour overnight shift, per the brief\'s own definition', function (): void {
    $shift = new ScheduleShift(['starts_at' => '09:00:00', 'ends_at' => '09:00:00']);

    expect($shift->crossesMidnight())->toBeTrue()
        ->and($shift->durationMinutes())->toBe(1440);
});

test('a bare H:i time (no seconds) works the same as H:i:s', function (): void {
    $shift = new ScheduleShift(['starts_at' => '22:00', 'ends_at' => '06:30']);

    expect($shift->crossesMidnight())->toBeTrue()
        ->and($shift->durationMinutes())->toBe(510);
});
