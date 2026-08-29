<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

/**
 * The published seam Modules\Paystubs depends on to show a masked SIN
 * on the printed paystub document — never
 * Modules\Users\Models\EmployeeConfidential directly, per
 * docs/adr/0001-module-boundaries.md, and never the *real* SIN: this
 * contract only ever exposes EmployeeConfidential::maskedSinNumber()'s
 * own already-masked output ("•••-•••-123"), the same pure-formatting,
 * no-audit-write accessor .claude/rules/users.md documents. A paystub
 * row never persists a SIN in any form (docs/payroll/phase-1-plan.md)
 * — this is a read-at-render-time-only path.
 */
interface MaskedSinReader
{
    /** Null when the employee has no confidential row, or no SIN on file. */
    public function maskedSinFor(int $userId): ?string;
}
