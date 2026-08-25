<?php

declare(strict_types=1);

namespace Modules\Core\ValueObjects\Concerns;

/**
 * Shared parsing/formatting for value objects backed by an integer scaled
 * by 100 (i.e. exactly 2 decimal places) — the counterpart to
 * ScaledThousandths for a quantity whose native reading is 2 decimals
 * rather than 3. Used by ProductHeight (centimetres). Uses bcmath so a
 * string like "179.32" is parsed exactly — never through native float
 * arithmetic.
 */
trait ScaledHundredths
{
    private const SCALE = 2;

    private const FACTOR = 100;

    private static function parseToHundredths(int|float|string $decimal): int
    {
        $normalized = bcadd((string) $decimal, '0', self::SCALE);

        return (int) bcmul($normalized, (string) self::FACTOR, 0);
    }

    private static function formatHundredths(int $hundredths): string
    {
        return bcdiv((string) $hundredths, (string) self::FACTOR, self::SCALE);
    }
}
