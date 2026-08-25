<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Modules\Core\ValueObjects\Concerns\ScaledHundredths;

/**
 * A tank dip-stick product height in centimetres, stored as an integer
 * scaled by 100 (2 decimal places) — the gauge reads to that precision,
 * and integer storage avoids float drift the same way FuelVolume/
 * FuelPrice do. Numerically identical to tenths of a millimetre, which
 * is how the fuel_volume_entry_grades.product_height_mm_tenths column
 * names its own scale — same integer, described in whichever unit is
 * clearer for the reader. Pair with
 * Modules\Core\Casts\ProductHeightCast on an Eloquent attribute.
 */
final class ProductHeight
{
    use ScaledHundredths;

    private function __construct(private readonly int $hundredthCentimetres) {}

    public static function fromHundredths(int $hundredthCentimetres): self
    {
        return new self($hundredthCentimetres);
    }

    /**
     * @param  int|float|string  $centimetres  Prefer string for exact
     *                                         input (e.g. a form field
     *                                         value).
     */
    public static function fromCentimetres(int|float|string $centimetres): self
    {
        return new self(self::parseToHundredths($centimetres));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function hundredths(): int
    {
        return $this->hundredthCentimetres;
    }

    public function toCentimetres(): string
    {
        return self::formatHundredths($this->hundredthCentimetres);
    }

    public function isZero(): bool
    {
        return $this->hundredthCentimetres === 0;
    }

    public function format(): string
    {
        return $this->toCentimetres().' cm';
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
