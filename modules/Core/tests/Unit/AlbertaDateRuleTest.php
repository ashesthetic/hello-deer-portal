<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Modules\Core\Rules\AlbertaDate;

test('accepts every valid display/ISO date format', function (string $value): void {
    $validator = Validator::make(['value' => $value], ['value' => [new AlbertaDate]]);

    expect($validator->passes())->toBeTrue();
})->with([
    '2026-08-13',
    '13/08/2026',
    '13 Aug 2026',
    '13 August 2026',
    'Thursday, 13 August 2026', // 2026-08-13's real weekday
    '2026-08-13 15:45',
    '13 Aug 2026, 3:45pm',
]);

test('rejects input matching no known format', function (): void {
    $validator = Validator::make(['value' => 'not a date'], ['value' => [new AlbertaDate]]);

    expect($validator->fails())->toBeTrue();
});

test('rejects a self-inconsistent date (wrong weekday for the actual calendar date)', function (): void {
    // 2026-08-13 is a Thursday, not a Monday — the round-trip check
    // inside AppDate::parse() catches this, not just a garbage string.
    $validator = Validator::make(['value' => 'Monday, 13 August 2026'], ['value' => [new AlbertaDate]]);

    expect($validator->fails())->toBeTrue();
});

test('rejects an empty value when paired with required (Laravel skips non-implicit rules for empty fields otherwise)', function (): void {
    $validator = Validator::make(['value' => ''], ['value' => ['required', new AlbertaDate]]);

    expect($validator->fails())->toBeTrue();
});
