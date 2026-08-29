<?php

declare(strict_types=1);

namespace Modules\Paystubs\Support;

/**
 * Exact rational round-half-up: round(numerator/denominator) to the
 * nearest integer, ties toward positive infinity — matching JS
 * Math.round() (2.5 -> 3, -2.5 -> -2), the same semantics
 * Modules\Paystubs\Services\PayrollCalculator needs to reproduce
 * hello-deer-apps/payroll/lib/t4127.js's round2() exactly. Extracted
 * here (Phase 6) rather than left private on the calculator once a
 * second caller — deriving regular_pay_cents from worked_minutes ×
 * hourly_wage_cents in Modules\Paystubs\Services\
 * PaystubGenerationService — needed the identical rounding rule
 * Source B itself uses for the same computation
 * (routes/payroll.js:140: Math.round(h * rate * 100) / 100).
 */
final class Rounding
{
    /**
     * $denominator must be positive; every call site in this module
     * passes a positive scale or period count.
     */
    public static function halfUp(int $numerator, int $denominator): int
    {
        $quotient = intdiv($numerator, $denominator);
        $remainder = $numerator - ($quotient * $denominator);

        if ($remainder < 0) {
            $remainder += $denominator;
            $quotient--;
        }

        if (2 * $remainder >= $denominator) {
            $quotient++;
        }

        return $quotient;
    }
}
