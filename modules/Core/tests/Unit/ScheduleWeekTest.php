<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Core\ValueObjects\ScheduleWeek;

afterEach(function (): void {
    config(['schedule.weeks_ahead' => 5]);
});

test('built from a Sunday snaps back to the correct Monday', function (): void {
    $week = ScheduleWeek::for('2026-08-30'); // a Sunday

    expect($week->startDate->toDateString())->toBe('2026-08-24')
        ->and($week->endDate()->toDateString())->toBe('2026-08-30');
});

test('built from a Monday returns itself', function (): void {
    $week = ScheduleWeek::for('2026-08-24'); // a Monday

    expect($week->startDate->toDateString())->toBe('2026-08-24');
});

test('label spells out both ends in full', function (): void {
    expect(ScheduleWeek::for('2026-08-24')->label())->toBe('Mon 24 Aug – Sun 30 Aug 2026');
});

test('days() returns exactly seven dates, Monday through Sunday, in order', function (): void {
    $days = ScheduleWeek::for('2026-08-26')->days();

    expect($days)->toHaveCount(7)
        ->and($days[0]->toDateString())->toBe('2026-08-24')
        ->and($days[6]->toDateString())->toBe('2026-08-30');
});

test('next() and previous() move by exactly one week and stay Monday-anchored', function (): void {
    $week = ScheduleWeek::for('2026-08-24');

    expect($week->next()->startDate->toDateString())->toBe('2026-08-31')
        ->and($week->previous()->startDate->toDateString())->toBe('2026-08-17');
});

test('contains() is true for every day in the week and false outside it', function (): void {
    $week = ScheduleWeek::for('2026-08-24');

    expect($week->contains('2026-08-24'))->toBeTrue()
        ->and($week->contains('2026-08-30'))->toBeTrue()
        ->and($week->contains('2026-08-23'))->toBeFalse()
        ->and($week->contains('2026-08-31'))->toBeFalse();
});

test('the selectable window returns exactly six weeks starting with the current one', function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-08-25 12:00:00', config('core.timezone')));

    $window = ScheduleWeek::selectableWindow();

    expect($window)->toHaveCount(6)
        ->and($window[0]->equals(ScheduleWeek::current()))->toBeTrue()
        ->and($window[5]->startDate->toDateString())->toBe(ScheduleWeek::current()->startDate->addWeeks(5)->toDateString());

    CarbonImmutable::setTestNow();
});

test('the selectable window respects a non-default weeks_ahead', function (): void {
    config(['schedule.weeks_ahead' => 2]);

    expect(ScheduleWeek::selectableWindow())->toHaveCount(3);
});

test('equals() compares by Monday date only', function (): void {
    expect(ScheduleWeek::for('2026-08-24')->equals(ScheduleWeek::for('2026-08-26')))->toBeTrue()
        ->and(ScheduleWeek::for('2026-08-24')->equals(ScheduleWeek::for('2026-08-31')))->toBeFalse();
});
