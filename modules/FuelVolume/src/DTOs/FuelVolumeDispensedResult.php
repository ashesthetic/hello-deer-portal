<?php

declare(strict_types=1);

namespace Modules\FuelVolume\DTOs;

use Carbon\CarbonImmutable;
use Modules\Core\ValueObjects\FuelVolume;

/**
 * FuelVolumeCalculator's per-grade result — display-only, never
 * persisted. hasPrevious() is false for the first-ever entry a store
 * makes for a given grade, the one case with nothing to compare
 * against; every other field is null in lockstep with it.
 */
final class FuelVolumeDispensedResult
{
    private function __construct(
        public readonly ?FuelVolume $previousVolume,
        public readonly ?CarbonImmutable $previousDate,
        public readonly ?FuelVolume $dispensed,
        public readonly ?int $gapDays,
        public readonly ?string $warning,
    ) {}

    public static function none(): self
    {
        return new self(null, null, null, null, null);
    }

    public static function make(
        FuelVolume $previousVolume,
        CarbonImmutable $previousDate,
        FuelVolume $dispensed,
        int $gapDays,
        ?string $warning,
    ): self {
        return new self($previousVolume, $previousDate, $dispensed, $gapDays, $warning);
    }

    public function hasPrevious(): bool
    {
        return $this->previousVolume !== null;
    }
}
