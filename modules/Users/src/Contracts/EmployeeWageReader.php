<?php

declare(strict_types=1);

namespace Modules\Users\Contracts;

/**
 * The published seam Modules\Paystubs depends on for "what is this
 * employee's hourly wage, in cents" — never
 * Modules\Users\Models\EmployeeConfidential directly, per
 * docs/adr/0001-module-boundaries.md. Deliberately a separate,
 * one-method contract from ActiveEmployeeReader rather than a method
 * added there: wage is EmployeeConfidential data (never eager-loaded,
 * loaded only where genuinely needed — .claude/rules/users.md), the
 * same sensitivity class as SIN, and earns the same "small, curated,
 * single-purpose" treatment that data already gets elsewhere in this
 * module (SIN's own separate reveal path) rather than being folded
 * into the general-purpose employee-lookup contract.
 *
 * Known limitation, not something this contract's shape can fix:
 * EmployeeConfidential has no wage-history table, only a current
 * value — hourlyWageCentsFor() can only ever answer "what is it right
 * now," not "what was it during a past pay period." Flagged in
 * docs/payroll/phase-1-plan.md's snapshot-requirements section; a
 * Paystub freezes whatever this returns at generation time into its
 * own hourly_wage_cents_snapshot column specifically because of this.
 */
interface EmployeeWageReader
{
    /**
     * Null when the employee has no EmployeeConfidential row at all,
     * or has one with no wage set — Modules\Paystubs treats either as
     * an exclusion (missing wage), never a silent zero.
     */
    public function hourlyWageCentsFor(int $userId): ?int;
}
