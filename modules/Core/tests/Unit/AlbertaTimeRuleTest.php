<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Modules\Core\Rules\AlbertaTime;

test('accepts every valid time format', function (string $value): void {
    $validator = Validator::make(['value' => $value], ['value' => [new AlbertaTime]]);

    expect($validator->passes())->toBeTrue();
})->with([
    '3:45pm',
    '11:20am',
    '12:05am',
    '3:45:30pm',
    '15:45',
]);

test('rejects a full date instead of a bare time', function (): void {
    $validator = Validator::make(['value' => '2026-08-13'], ['value' => [new AlbertaTime]]);

    expect($validator->fails())->toBeTrue();
});

test('rejects garbage input', function (): void {
    $validator = Validator::make(['value' => 'not a time'], ['value' => [new AlbertaTime]]);

    expect($validator->fails())->toBeTrue();
});

test('rejects an empty value when paired with required (Laravel skips non-implicit rules for empty fields otherwise)', function (): void {
    $validator = Validator::make(['value' => ''], ['value' => ['required', new AlbertaTime]]);

    expect($validator->fails())->toBeTrue();
});
