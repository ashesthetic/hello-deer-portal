<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Modules\Core\ValueObjects\Concerns\ScaledThousandths;

/**
 * A fuel price in dollars per litre, stored as an integer scaled by 1000
 * (3 decimal places) — Canadian pump pricing uses tenths of a cent (e.g.
 * 149.9 ¢/L = $1.499/L), which lands exactly on 3 decimal places in
 * dollar form. Pair with Modules\Core\Casts\FuelPriceCast on an Eloquent
 * attribute.
 */
final class FuelPrice
{
    use ScaledThousandths;

    private function __construct(private readonly int $thousandthDollars) {}

    public static function fromThousandths(int $thousandthDollars): self
    {
        return new self($thousandthDollars);
    }

    /**
     * @param  int|float|string  $dollarsPerLitre  Prefer string for exact
     *                                             input (e.g. "1.499").
     */
    public static function fromDollarsPerLitre(int|float|string $dollarsPerLitre): self
    {
        return new self(self::parseToThousandths($dollarsPerLitre));
    }

    public function thousandths(): int
    {
        return $this->thousandthDollars;
    }

    public function toDollarsPerLitre(): string
    {
        return self::formatThousandths($this->thousandthDollars);
    }

    /**
     * Multiplies this price by a volume to produce an exact Money total,
     * rounded to the nearest cent. Both operands are integers under the
     * hood (thousandths x thousandths), so this never touches a float.
     *
     * price(x1000) * volume(x1000) = dollars_total x 1_000_000, and
     * cents = dollars_total x 100, so the product is divided by 10_000
     * (half the divisor added first, for half-up rounding to the cent).
     */
    public function multiplyBy(FuelVolume $volume): Money
    {
        $cents = intdiv(
            $this->thousandthDollars * $volume->thousandths() + 5_000,
            10_000
        );

        return Money::fromCents($cents);
    }

    public function format(): string
    {
        return '$'.$this->toDollarsPerLitre().'/L';
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
