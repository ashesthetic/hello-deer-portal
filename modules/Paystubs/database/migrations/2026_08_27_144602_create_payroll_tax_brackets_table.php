<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One marginal-rate bracket (federal or Alberta) belonging to one
 * payroll_rate_tables row — the standard CRA T4127 "Option 1" shape,
 * tax = rate*income - K. threshold_cents null means the top (unbounded)
 * bracket. No store_id, matching the parent table's own exception.
 *
 * The Alberta bracket for $154,259-$185,111 stores rate 122 (not the
 * presumed 0.12) verbatim per your Phase 3 ruling — ported exactly as
 * hello-deer-apps/payroll/lib/t4127.js:40 has it, guarded at
 * calculation time by Modules\Paystubs\Exceptions\
 * ImplausibleTaxRateException rather than silently corrected here. See
 * docs/payroll/legacy-findings.md §3.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payroll_tax_brackets', function (Blueprint $table): void {
            $table->id();

            $table->foreignId('rate_table_id')->constrained('payroll_rate_tables')->cascadeOnDelete();
            $table->string('jurisdiction'); // Modules\Paystubs\Enums\TaxJurisdiction: federal | alberta
            $table->unsignedTinyInteger('sort_order');
            $table->unsignedInteger('threshold_cents')->nullable(); // null = unbounded top bracket
            $table->unsignedInteger('rate_basis_points');
            $table->unsignedInteger('k_cents');

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->index(['rate_table_id', 'jurisdiction', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_tax_brackets');
    }
};
