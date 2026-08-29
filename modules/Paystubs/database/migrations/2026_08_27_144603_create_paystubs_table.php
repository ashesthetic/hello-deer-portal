<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One row per employee per pay period — see docs/payroll/phase-1-plan.md
 * for the full schema rationale. work_date-shaped columns (pay_date,
 * period_start, period_end) are plain calendar dates, no
 * HasBusinessDate/BusinessDateCast — the same reasoning
 * work_hours.work_date already documents: a pay date is derived
 * deterministically by Modules\Paystubs\ValueObjects\PayPeriod, not
 * tied to any instant BusinessDayResolver's cutover math could apply
 * to. tax_year is a plain lookup key into payroll_rate_tables (not a
 * hard FK) — the composite active-only unique index that table's own
 * migration puts on tax_year isn't a clean FK target, and a hard
 * delete never happens anyway (banned outright), so the FK would
 * protect against something that can't occur.
 *
 * total_deductions_cents and net_pay_cents are deliberately NOT
 * columns here — both are always fully derived from the other columns
 * on this same row, so per .claude/rules/money.md they're accessors on
 * the Paystub model instead, which is also what makes
 * PaystubCalculationResult::reconciles() an unbreakable-by-construction
 * guarantee rather than something that could drift.
 *
 * Uniqueness: one paystub per (user_id, pay_date, tax_year), active
 * rows only — Blueprint::uniqueActive() only covers a single column
 * (see payroll_rate_tables' own migration), so this hand-rolls the
 * same shadow-column technique work_hours/schedules already use
 * (.claude/rules/soft-deletes.md's "Unique constraints" section): a
 * voided paystub's shadow value goes NULL, freeing its slot for
 * reissue without a false-positive collision against any number of
 * other voided rows sharing the same key. Proven by
 * modules/Paystubs/tests/Feature/PaystubReissueTest.php.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paystubs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('store_id')->constrained();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();

            $table->date('pay_date');
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedSmallInteger('tax_year');
            $table->unsignedTinyInteger('period_number');

            // Snapshots — frozen at generation time, never refreshed on read.
            $table->string('employee_display_name_snapshot');
            $table->unsignedInteger('hourly_wage_cents_snapshot');
            $table->unsignedInteger('worked_minutes_snapshot');

            // Earnings.
            $table->unsignedInteger('regular_pay_cents');
            $table->unsignedInteger('vacation_pay_cents');
            $table->unsignedInteger('gross_pay_cents');

            // Deductions — this period.
            $table->unsignedInteger('cpp1_cents');
            $table->unsignedInteger('cpp2_cents');
            $table->unsignedInteger('ei_cents');
            $table->unsignedInteger('federal_tax_cents');
            $table->unsignedInteger('provincial_tax_cents');

            // YTD, as of this paystub — calculator output, not derivable
            // from this row alone, so unlike total/net these ARE columns.
            $table->unsignedInteger('ytd_gross_cents');
            $table->unsignedInteger('ytd_cpp1_cents');
            $table->unsignedInteger('ytd_cpp2_cents');
            $table->unsignedInteger('ytd_ei_cents');
            $table->unsignedInteger('ytd_federal_tax_cents');
            $table->unsignedInteger('ytd_provincial_tax_cents');

            $table->timestamp('generated_at');
            $table->foreignId('generated_by')->constrained('users')->restrictOnDelete();

            // Void-and-reissue (docs/payroll/phase-1-plan.md decision 3):
            // set on the replacement row, pointing back at the voided
            // original. No cascade — a reissued paystub outlives the
            // voided one's own soft-delete.
            $table->foreignId('reissue_of_paystub_id')->nullable()->constrained('paystubs')->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();

            $table->unsignedBigInteger('employee_period_active_uid')
                ->nullable()
                ->storedAs('CASE WHEN `deleted_at` IS NULL THEN 0 ELSE NULL END');
            $table->unique(
                ['user_id', 'pay_date', 'tax_year', 'employee_period_active_uid'],
                'paystubs_employee_period_unique',
            );

            $table->index('pay_date');
            $table->index('tax_year');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paystubs');
    }
};
