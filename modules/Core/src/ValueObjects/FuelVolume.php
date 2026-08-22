<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects;

use Modules\Core\ValueObjects\Concerns\ScaledThousandths;

/**
 * A fuel volume in litres, stored as an integer scaled by 1000 (3 decimal
 * places) — pump meters report to that precision, and integer storage
 * avoids float drift over thousands of transactions. Pair with
 * Modules\Core\Casts\FuelVolumeCast on an Eloquent attribute.
 */
final class FuelVolume
{
    use ScaledThousandths;

    private function __construct(private readonly int $thousandthLitres) {}

    public static function fromThousandths(int $thousandthLitres): self
    {
        return new self($thousandthLitres);
    }

    /**
     * @param  int|float|string  $litres  Prefer string for exact input
     *                                    (e.g. a form field value).
     */
    public static function fromLitres(int|float|string $litres): self
    {
        return new self(self::parseToThousandths($litres));
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public function thousandths(): int
    {
        return $this->thousandthLitres;
    }

    public function toLitres(): string
    {
        return self::formatThousandths($this->thousandthLitres);
    }

    public function add(self $other): self
    {
        return new self($this->thousandthLitres + $other->thousandthLitres);
    }

    public function subtract(self $other): self
    {
        return new self($this->thousandthLitres - $other->thousandthLitres);
    }

    public function isZero(): bool
    {
        return $this->thousandthLitres === 0;
    }

    public function format(): string
    {
        return $this->toLitres().' L';
    }

    public function __toString(): string
    {
        return $this->format();
    }
}
