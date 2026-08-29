<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * CPP/CPP2/EI/federal/Alberta constants for one tax year — never
 * edited in place once a paystub has used it, only superseded by a new
 * tax year's row (Modules\Paystubs\ValueObjects\PayrollRateTable's own
 * docblock, and docs/payroll/phase-1-plan.md).
 *
 * No store_id / BelongsToStore — these constants aren't per-store data,
 * the same documented exception .claude/rules/migrations.md already
 * carves out for `tax_rates` itself. Still soft-deletable: non-negotiable
 * #4 (root CLAUDE.md) has no exceptions, even for a reference table.
 *
 * Rates are Modules\Core\ValueObjects\Percentage (basis points, ×100 —
 * exact for every constant here: 5.95%, 1.63%, 20.5%, ... all terminate
 * at 2 decimal places) via Modules\Core\Casts\PercentageCast, the same
 * pattern TaxRate::rate_basis_points already established — not a
 * bespoke scale. Money-shaped constants use MoneyCast, per
 * non-negotiable #3, the same as everywhere else in this app.
 *
 * source_citation and the exact values here mirror
 * hello-deer-panel/app/public — no wait, hello-deer-apps/payroll/
 * lib/t4127.js:9-44 verbatim, including the confirmed-live Alberta
 * bracket bug (see payroll_tax_brackets' own migration docblock) —
 * ported per your Phase 3 ruling, not silently corrected. See
 * docs/payroll/legacy-findings.md §3 and its Discrepancy Log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_rate_tables', function (Blueprint $table): void {
            $table->id();

            $table->unsignedSmallInteger('tax_year');
            $table->string('source_citation');

            $table->unsignedInteger('cpp1_rate_basis_points');
            $table->unsignedInteger('cpp1_enhanced_rate_basis_points');
            $table->unsignedInteger('cpp1_base_rate_basis_points');
            $table->unsignedInteger('cpp1_max_contribution_cents');
            $table->unsignedInteger('cpp1_max_base_credit_cents');
            $table->unsignedInteger('cpp1_basic_exemption_per_period_cents');

            $table->unsignedInteger('cpp2_rate_basis_points');
            $table->unsignedInteger('cpp2_lower_threshold_cents');
            $table->unsignedInteger('cpp2_upper_threshold_cents');
            $table->unsignedInteger('cpp2_max_contribution_cents');

            $table->unsignedInteger('ei_rate_basis_points');
            $table->unsignedInteger('ei_max_premium_cents');

            $table->unsignedInteger('federal_credit_rate_basis_points');
            $table->unsignedInteger('alberta_credit_rate_basis_points');
            $table->unsignedInteger('alberta_bpa_cents');
            $table->unsignedInteger('federal_cea_cents');

            $table->unsignedInteger('federal_bpaf_full_cents');
            $table->unsignedInteger('federal_bpaf_minimum_cents');
            $table->unsignedInteger('federal_bpaf_threshold_low_cents');
            $table->unsignedInteger('federal_bpaf_threshold_high_cents');
            $table->unsignedInteger('federal_bpaf_slope_numerator');
            $table->unsignedInteger('federal_bpaf_slope_denominator');

            $table->unsignedInteger('alberta_k5p_threshold_cents');

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            // One rate table per tax year, active rows only — a
            // superseded/voided vintage frees up its year for a
            // corrected replacement. Blueprint::uniqueActive() covers
            // a single column, which is exactly what's needed here
            // (unlike paystubs' own composite key — see that
            // migration for the multi-column shadow-column variant).
            $table->uniqueActive('tax_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_rate_tables');
    }
};
