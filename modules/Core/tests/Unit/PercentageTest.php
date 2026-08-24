<?php

declare(strict_types=1);

use Modules\Core\ValueObjects\Percentage;

test('Percentage round-trips exactly to 2 decimal places, positive and negative', function (): void {
    expect(Percentage::fromPercent('12.50')->toPercentString())->toBe('12.50')
        ->and(Percentage::fromPercent('-5.25')->toPercentString())->toBe('-5.25')
        ->and(Percentage::fromPercent('0')->toPercentString())->toBe('0.00');
});

test('Percentage stores basis points relative to the percentage itself', function (): void {
    expect(Percentage::fromPercent('12.50')->basisPoints())->toBe(1250)
        ->and(Percentage::fromPercent('-5.25')->basisPoints())->toBe(-525)
        ->and(Percentage::fromBasisPoints(-525)->toPercentString())->toBe('-5.25');
});

test('Percentage::toFraction() matches TaxRate::asFraction()\'s own bcdiv-by-10000 convention', function (): void {
    expect(Percentage::fromPercent('5.00')->toFraction())->toBe('0.0500')
        ->and(Percentage::fromPercent('-12.50')->toFraction())->toBe('-0.1250');
});

test('Percentage::isNegative/isZero', function (): void {
    expect(Percentage::fromPercent('-0.01')->isNegative())->toBeTrue()
        ->and(Percentage::fromPercent('0.01')->isNegative())->toBeFalse()
        ->and(Percentage::zero()->isZero())->toBeTrue()
        ->and(Percentage::fromPercent('0.01')->isZero())->toBeFalse();
});

test('Percentage::format() appends a % sign, sign-preserving', function (): void {
    expect(Percentage::fromPercent('12.50')->format())->toBe('12.50%')
        ->and(Percentage::fromPercent('-5.25')->format())->toBe('-5.25%');
});
