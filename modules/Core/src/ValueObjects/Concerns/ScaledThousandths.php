<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects\Concerns;

/**
 * Shared parsing/formatting for value objects backed by an integer scaled
 * by 1000 (i.e. exactly 3 decimal places), used by both FuelVolume
 * (litres) and FuelPrice (dollars per litre, matching Canadian pump
 * pricing's tenths-of-a-cent convention). Uses bcmath so a string like
 * "149.900" is parsed exactly — never through native float arithmetic.
 */
trait ScaledThousandths
{
    private const SCALE = 3;

    private const FACTOR = 1000;

    private static function parseToThousandths(int|float|string $decimal): int
    {
        $normalized = bcadd((string) $decimal, '0', self::SCALE);

        return (int) bcmul($normalized, (string) self::FACTOR, 0);
    }

    private static function formatThousandths(int $thousandths): string
    {
        return bcdiv((string) $thousandths, (string) self::FACTOR, self::SCALE);
    }
}
