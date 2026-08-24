<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

/**
 * A percentage stored as an integer scaled by 100 (2 decimal places —
 * "basis points" relative to the percentage itself, matching
 * Modules\Core\Models\TaxRate::$rate_basis_points's own convention:
 * 1250 = 12.50%), never a float. Unlike Money this is explicitly
 * signed — a negative percentage (e.g. a section trading at a loss) is
 * a normal, expected value here, not an error condition worth guarding
 * against. Uses bcmath so a string like "12.50" or "-5.25" is parsed
 * exactly. Pair with Modules\Core\Casts\PercentageCast on an Eloquent
 * attribute.
 */
final class Percentage
{
    private const SCALE = 2;

    private const FACTOR = 100;

    private function __construct(private readonly int $basisPoints) {}

    public static function fromBasisPoints(int $basisPoints): self
    {
        return new self($basisPoints);
    }

    /**
     * @param  int|float|string  $percent  Prefer string for exact input
     *                                     (e.g. "12.50" or "-5.25").
     */
    public static function fromPercent(int|float|string $percent): self
    {
        $normalized = bcadd((string) $percent, '0', self::SCALE);

        return new self((int) bcmul($normalized, (string) self::FACTOR, 0));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function basisPoints(): int
    {
        return $this->basisPoints;
    }

    /**
     * Plain decimal string, e.g. "12.50" or "-5.25" — no % sign. For
     * pre-filling a form input's value, never for display (use
     * format() for that).
     */
    public function toPercentString(): string
    {
        return bcdiv((string) $this->basisPoints, (string) self::FACTOR, self::SCALE);
    }

    /**
     * The fraction this percentage represents, e.g. "0.1250" for
     * 12.50% — for feeding a Money::multiply() calculation, never a
     * float. Mirrors TaxRate::asFraction()'s own bcdiv-by-10000.
     */
    public function toFraction(): string
    {
        return bcdiv((string) $this->basisPoints, '10000', 4);
    }

    public function isNegative(): bool
    {
        return $this->basisPoints < 0;
    }

    public function isZero(): bool
    {
        return $this->basisPoints === 0;
    }

    public function format(): string
    {
        return $this->toPercentString().'%';
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
