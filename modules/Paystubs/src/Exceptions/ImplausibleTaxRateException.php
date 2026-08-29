<?php

declare(strict_types=1);

namespace Modules\Paystubs\Exceptions;

use RuntimeException;

/**
 * Thrown when a tax bracket's rate is >= 100% and a real calculation
 * would actually apply it — the guard your Phase 3 ruling asked for
 * around the confirmed-live Alberta bracket bug
 * (docs/payroll/legacy-findings.md §3: rate 122 instead of the
 * presumed 0.12, for annualized income $154,259-$185,111). The rate
 * table is still allowed to *contain* the exact value extracted from
 * Source B — this only trips when PayrollCalculator is about to use
 * it to compute a real employee's tax, so it can never silently
 * produce a six-figure "tax" and a deeply negative net pay the way
 * Source B itself would.
 */
final class ImplausibleTaxRateException extends RuntimeException {}
