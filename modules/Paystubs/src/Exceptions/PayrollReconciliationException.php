<?php

declare(strict_types=1);

namespace Modules\Paystubs\Exceptions;

use RuntimeException;

/**
 * Thrown if a PaystubCalculationResult ever fails net == gross -
 * sum(deductions), exactly, in cents — the explicit "fail loudly"
 * assertion the Phase 3 brief asks for. Structurally this should be
 * unreachable (see PaystubCalculationResult's own docblock), which is
 * exactly why it's still asserted: the day this ever fires is the day
 * that invariant broke, and it must never fail silently instead.
 */
final class PayrollReconciliationException extends RuntimeException {}
