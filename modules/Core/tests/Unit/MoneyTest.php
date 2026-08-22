<?php

declare(strict_types=1);

use Modules\Core\ValueObjects\Money;

test('fromCents and cents round-trip exactly', function (): void {
    expect(Money::fromCents(1050)->cents())->toBe(1050);
});

test('fromDollars parses a decimal string exactly, never through a float', function (): void {
    expect(Money::fromDollars('19.99')->cents())->toBe(1999);
});

test('add and subtract are exact', function (): void {
    $total = Money::fromCents(1050)->add(Money::fromCents(250));

    expect($total->cents())->toBe(1300);

    expect($total->subtract(Money::fromCents(300))->cents())->toBe(1000);
});

test('multiply rounds half up to the nearest cent', function (): void {
    // $1.00 x 0.125 = 12.5 cents exactly — needs rounding either way,
    // and HALF_UP is the mode Money::multiply() defaults to.
    expect(Money::fromCents(100)->multiply('0.125')->cents())->toBe(13);
});

test('zero, isZero, isPositive, isNegative', function (): void {
    expect(Money::zero()->isZero())->toBeTrue()
        ->and(Money::fromCents(100)->isPositive())->toBeTrue()
        ->and(Money::fromCents(-100)->isNegative())->toBeTrue();
});

test('toDecimalString has no currency symbol or thousands separator', function (): void {
    expect(Money::fromCents(123456)->toDecimalString())->toBe('1234.56');
});

test('format renders a locale currency string', function (): void {
    expect(Money::fromCents(150000)->format())->toContain('1,500.00');
});
