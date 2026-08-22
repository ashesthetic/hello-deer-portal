<?php

declare(strict_types=1);

use Modules\Core\ValueObjects\FuelPrice;
use Modules\Core\ValueObjects\FuelVolume;

test('FuelVolume round-trips exactly to 3 decimal places', function (): void {
    expect(FuelVolume::fromLitres('40.123')->toLitres())->toBe('40.123');
});

test('FuelPrice round-trips exactly, matching tenths-of-a-cent pump pricing', function (): void {
    // 149.9 ¢/L == $1.499/L
    expect(FuelPrice::fromDollarsPerLitre('1.499')->toDollarsPerLitre())->toBe('1.499');
});

test('FuelPrice::multiplyBy(FuelVolume) computes an exact Money total', function (): void {
    $total = FuelPrice::fromDollarsPerLitre('1.499')->multiplyBy(FuelVolume::fromLitres('40.000'));

    expect($total->cents())->toBe(5996); // 1.499 * 40 = 59.96 exactly
});

test('FuelPrice::multiplyBy rounds a non-exact result to the nearest cent', function (): void {
    // 1.111 * 10.005 = 11.1155550... -> $11.12 half-up
    $total = FuelPrice::fromDollarsPerLitre('1.111')->multiplyBy(FuelVolume::fromLitres('10.005'));

    expect($total->cents())->toBe(1112);
});
