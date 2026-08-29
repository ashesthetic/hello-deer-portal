<?php

declare(strict_types=1);

namespace Modules\Paystubs\Exceptions;

use RuntimeException;

/**
 * No Modules\Paystubs\Models\PayrollRateTable exists for the tax year
 * a pay date falls in — a whole-batch blocker, not a per-employee
 * exclusion (docs/payroll/phase-1-plan.md's exclusion categories are
 * "zero hours, missing wage" — a missing rate table is a different
 * kind of problem, a setup gap that must be fixed before *any*
 * paystub for that tax year can be generated, not something an
 * individual employee can be excluded around).
 */
final class MissingRateTableException extends RuntimeException {}
