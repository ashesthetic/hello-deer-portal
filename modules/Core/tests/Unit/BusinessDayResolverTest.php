<?php

declare(strict_types=1);

use Carbon\CarbonImmutable;
use Modules\Core\Services\BusinessDayResolver;

test('with the default 00:00 cutover, business day equals calendar day', function (): void {
    config(['core.business_day_start_offset' => '00:00']);

    $resolver = new BusinessDayResolver;

    // Noon local time, well clear of any cutover ambiguity.
    $instant = CarbonImmutable::parse('2026-03-15 12:00:00', 'America/Edmonton')->utc();

    expect($resolver->forInstant($instant)->label())->toBe('2026-03-15');
});

test('a non-midnight cutover pushes an early-morning instant onto the previous business day', function (): void {
    config(['core.business_day_start_offset' => '05:00']);

    $resolver = new BusinessDayResolver;

    // 2am local — before the 5am cutover, so it belongs to March 14th's
    // business day even though the calendar date is already March 15th.
    $instant = CarbonImmutable::parse('2026-03-15 02:00:00', 'America/Edmonton')->utc();

    $businessDay = $resolver->forInstant($instant);

    expect($businessDay->label())->toBe('2026-03-14')
        ->and($businessDay->contains($instant))->toBeTrue();
});

test('BusinessDay::contains respects the cutover boundary', function (): void {
    config(['core.business_day_start_offset' => '05:00']);

    $resolver = new BusinessDayResolver;
    $businessDay = $resolver->forInstant(CarbonImmutable::parse('2026-03-15 12:00:00', 'America/Edmonton')->utc());

    $justBeforeCutover = CarbonImmutable::parse('2026-03-16 04:59:59', 'America/Edmonton')->utc();
    $justAfterCutover = CarbonImmutable::parse('2026-03-16 05:00:01', 'America/Edmonton')->utc();

    expect($businessDay->contains($justBeforeCutover))->toBeTrue()
        ->and($businessDay->contains($justAfterCutover))->toBeFalse();
});
