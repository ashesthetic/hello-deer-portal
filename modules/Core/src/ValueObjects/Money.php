<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Brick\Math\RoundingMode;
use Brick\Money\Money as BrickMoney;

/**
 * All currency in this app is Canadian dollars, stored as integer cents —
 * never floats. This wraps brick/money (correct integer-minor-unit
 * arithmetic, no float rounding surprises) fixed to CAD, rather than
 * pulling in a Laravel-specific money wrapper package. See
 * docs/adr/0003-money-and-audit-trail.md for the reasoning.
 *
 * Pair with Modules\Core\Casts\MoneyCast to store this on an Eloquent
 * attribute as an integer cents column.
 */
final class Money
{
    public const CURRENCY = 'CAD';

    private function __construct(private readonly BrickMoney $money) {}

    public static function fromCents(int $cents): self
    {
        return new self(BrickMoney::ofMinor($cents, self::CURRENCY));
    }

    /**
     * @param  int|float|string  $dollars  Prefer int/string; a float
     *                                     argument is still converted
     *                                     exactly via brick/math, not
     *                                     native float arithmetic.
     */
    public static function fromDollars(int|float|string $dollars): self
    {
        return new self(BrickMoney::of($dollars, self::CURRENCY));
    }

    public static function zero(): self
    {
        return self::fromCents(0);
    }

    public function cents(): int
    {
        return $this->money->getMinorAmount()->toInt();
    }

    public function add(self $other): self
    {
        return new self($this->money->plus($other->money));
    }

    public function subtract(self $other): self
    {
        return new self($this->money->minus($other->money));
    }

    public function multiply(int|float|string $factor, RoundingMode $rounding = RoundingMode::HalfUp): self
    {
        return new self($this->money->multipliedBy($factor, $rounding));
    }

    public function isZero(): bool
    {
        return $this->money->isZero();
    }

    public function isPositive(): bool
    {
        return $this->money->isPositive();
    }

    public function isNegative(): bool
    {
        return $this->money->isNegative();
    }

    public function equals(self $other): bool
    {
        return $this->money->isEqualTo($other->money);
    }

    public function greaterThan(self $other): bool
    {
        return $this->money->isGreaterThan($other->money);
    }

    public function lessThan(self $other): bool
    {
        return $this->money->isLessThan($other->money);
    }

    /**
     * Plain decimal string, e.g. "1234.56" — no currency symbol or
     * thousands separator. For pre-filling a form input's value, never
     * for display (use format() for that).
     */
    public function toDecimalString(): string
    {
        return (string) $this->money->getAmount();
    }

    /**
     * Locale-formatted display string, e.g. "$1,234.56". Requires ext-intl
     * (present on all local/production targets for this app).
     */
    public function format(string $locale = 'en_CA'): string
    {
        return $this->money->formatToLocale($locale);
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
