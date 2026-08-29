<?php

declare(strict_types=1);

namespace Modules\Paystubs\Services;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Core\Services\Service;
use Modules\Core\Support\AppDate;
use Modules\Core\ValueObjects\Money;
use Modules\Paystubs\DTOs\PaystubExclusion;
use Modules\Paystubs\DTOs\PaystubGenerationPreview;
use Modules\Paystubs\DTOs\PaystubPreviewLine;
use Modules\Paystubs\DTOs\PendingPayDate;
use Modules\Paystubs\Enums\ExclusionReason;
use Modules\Paystubs\Enums\PayDateStatus;
use Modules\Paystubs\Exceptions\MissingRateTableException;
use Modules\Paystubs\Models\PayrollRateTable;
use Modules\Paystubs\Models\Paystub;
use Modules\Paystubs\Support\Rounding;
use Modules\Paystubs\ValueObjects\PayPeriod;
use Modules\Paystubs\ValueObjects\PaystubCalculationInput;
use Modules\Users\Contracts\ActiveEmployeeReader;
use Modules\Users\Contracts\EmployeeWageReader;
use Modules\WorkHours\Contracts\PaystubHoursReader;

/**
 * pendingPayDates()/preview()/confirm() share the same "who's eligible,
 * what do they get paid" logic — confirm() calls preview() itself and
 * persists exactly what it returns, never a separate re-derivation, the
 * same "the confirmation screen shows exactly what apply() is about to
 * do" guarantee Modules\WorkHours\Services\WorkHoursPushService makes
 * for its own preview/apply pair. Nothing from the browser is ever
 * trusted for the actual figures — the only client input across this
 * whole flow is which pay date to act on.
 *
 * Reads Modules\WorkHours\Contracts\PaystubHoursReader and
 * Modules\Users\Contracts\{ActiveEmployeeReader,EmployeeWageReader}
 * exclusively — never those modules' models directly, per
 * docs/adr/0001-module-boundaries.md. See Modules\Paystubs\Models\Paystub's
 * own docblock for why this module's own model is fine to query
 * directly here.
 *
 * Vacation pay is currently always $0 — Phase 0's reconnaissance found
 * Source B treats it as an admin-toggled 4%-of-regular option with no
 * ruling yet on whether it should be automatic here (see
 * docs/payroll/legacy-findings.md §1's vacation-pay findings and the
 * open question it left). Rather than invent a policy, gross pay is
 * regular pay only until that's decided — flagged again here, at the
 * Phase 6 STOP, not silently resolved.
 */
final class PaystubGenerationService extends Service
{
    public function __construct(
        private readonly PaystubHoursReader $hours,
        private readonly ActiveEmployeeReader $activeEmployees,
        private readonly EmployeeWageReader $wages,
        private readonly PayrollCalculator $calculator,
        private readonly PaystubWriter $writer,
    ) {}

    /**
     * Every not-yet-fully-generated pay date from the configured
     * payroll start date through the most recent one whose period has
     * actually finished — a pay date whose period hasn't ended yet has
     * incomplete hours by definition, so it's never offered early.
     *
     * @return list<PendingPayDate>
     */
    public function pendingPayDates(): array
    {
        $start = CarbonImmutable::parse(config('paystubs.payroll_start_date'));
        $today = AppDate::today();

        $pending = [];

        foreach (PayPeriod::payDatesBetween($start, $today) as $payDate) {
            $period = PayPeriod::payDateToPeriod($payDate);

            if ($period->periodEnd->greaterThan($today)) {
                continue;
            }

            $eligibleCount = count($this->eligibleUserIds($period->periodStart, $period->periodEnd));

            if ($eligibleCount === 0) {
                continue;
            }

            $generatedCount = Paystub::query()
                ->where('pay_date', $payDate->toDateString())
                ->where('tax_year', $period->taxYear)
                ->count();

            $status = match (true) {
                $generatedCount === 0 => PayDateStatus::NotStarted,
                $generatedCount >= $eligibleCount => PayDateStatus::Complete,
                default => PayDateStatus::Partial,
            };

            if ($status === PayDateStatus::Complete) {
                continue;
            }

            $pending[] = new PendingPayDate(
                payDate: $payDate,
                periodStart: $period->periodStart,
                periodEnd: $period->periodEnd,
                taxYear: $period->taxYear,
                eligibleCount: $eligibleCount,
                generatedCount: $generatedCount,
                status: $status,
            );
        }

        return $pending;
    }

    /**
     * Computes the full paystub preview for $payDate — nothing is
     * persisted. Throws MissingRateTableException if no rate table
     * exists for the pay date's tax year (a whole-batch setup gap, not
     * a per-employee exclusion — see that exception's own docblock).
     */
    public function preview(CarbonImmutable $payDate): PaystubGenerationPreview
    {
        $period = PayPeriod::payDateToPeriod($payDate);

        $rateTableModel = PayrollRateTable::query()->where('tax_year', $period->taxYear)->first();

        if ($rateTableModel === null) {
            throw new MissingRateTableException(
                "No payroll rate table exists for tax year {$period->taxYear} — add one before generating paystubs for this pay date."
            );
        }

        $rateTable = $rateTableModel->toCalculationRateTable();

        $alreadyGeneratedUserIds = Paystub::query()
            ->where('pay_date', $payDate->toDateString())
            ->where('tax_year', $period->taxYear)
            ->pluck('user_id')
            ->all();

        $candidateUserIds = array_values(array_diff(
            $this->eligibleUserIds($period->periodStart, $period->periodEnd),
            $alreadyGeneratedUserIds,
        ));

        if ($candidateUserIds === []) {
            return new PaystubGenerationPreview(
                payDate: $payDate,
                periodStart: $period->periodStart,
                periodEnd: $period->periodEnd,
                taxYear: $period->taxYear,
                periodNumber: $period->periodNumber,
                lines: [],
                exclusions: [],
            );
        }

        $employeeNames = $this->activeEmployees->findMany($candidateUserIds)->pluck('name', 'id');

        // Any of these candidates who already has a *voided* paystub
        // for this exact pay date/tax year — regenerating them here is
        // a reissue, not a fresh generation, and the preview must say
        // so rather than let it happen silently (Phase 7 brief).
        $voidedSiblingIds = Paystub::onlyTrashed()
            ->where('pay_date', $payDate->toDateString())
            ->where('tax_year', $period->taxYear)
            ->whereIn('user_id', $candidateUserIds)
            ->latest('id')
            ->get(['id', 'user_id'])
            ->keyBy('user_id')
            ->map(fn (Paystub $voided): int => $voided->id);

        $lines = [];
        $exclusions = [];

        foreach ($candidateUserIds as $userId) {
            $displayName = $employeeNames[$userId] ?? "User #{$userId}";

            $workedMinutes = $this->hours->totalWorkedMinutesForUserBetween($userId, $period->periodStart, $period->periodEnd);

            if ($workedMinutes === 0) {
                $exclusions[] = new PaystubExclusion($userId, $displayName, ExclusionReason::ZeroHours);

                continue;
            }

            $wageCents = $this->wages->hourlyWageCentsFor($userId);

            if ($wageCents === null) {
                $exclusions[] = new PaystubExclusion($userId, $displayName, ExclusionReason::MissingWage);

                continue;
            }

            // Rounding::halfUp(), matching routes/payroll.js:140's own
            // Math.round(hours * rate * 100) / 100 — worked_minutes/60
            // hours times cents-per-hour, rounded once to the cent.
            $regularPayCents = Rounding::halfUp($workedMinutes * $wageCents, 60);
            $vacationPayCents = 0; // see this class's own docblock

            $priorYtd = $this->priorYtdFor($userId, $period->taxYear);

            $result = $this->calculator->calculate(new PaystubCalculationInput(
                grossPayCents: $regularPayCents + $vacationPayCents,
                periodNumber: $period->periodNumber,
                rateTable: $rateTable,
                ytdGrossPrevCents: $priorYtd['gross'],
                ytdCpp1PrevCents: $priorYtd['cpp1'],
                ytdCpp2PrevCents: $priorYtd['cpp2'],
                ytdEiPrevCents: $priorYtd['ei'],
                ytdFederalTaxPrevCents: $priorYtd['federal'],
                ytdProvincialTaxPrevCents: $priorYtd['provincial'],
            ));

            $lines[] = new PaystubPreviewLine(
                userId: $userId,
                displayName: $displayName,
                hourlyWageCents: $wageCents,
                workedMinutes: $workedMinutes,
                regularPayCents: $regularPayCents,
                vacationPayCents: $vacationPayCents,
                result: $result,
                sourceRows: $this->hours->sourceRowsForUserBetween($userId, $period->periodStart, $period->periodEnd),
                reissueOfPaystubId: $voidedSiblingIds[$userId] ?? null,
            );
        }

        return new PaystubGenerationPreview(
            payDate: $payDate,
            periodStart: $period->periodStart,
            periodEnd: $period->periodEnd,
            taxYear: $period->taxYear,
            periodNumber: $period->periodNumber,
            lines: $lines,
            exclusions: $exclusions,
        );
    }

    /**
     * Recomputes the preview fresh and persists every line in ONE
     * transaction (Phase 6 brief: "Page 3 — confirm. Single
     * transaction.") — an employee-level write failure (the unique
     * constraint catching a genuine concurrent double-generation, e.g.)
     * rolls back the whole batch, not just that one employee.
     * Modules\Paystubs\Services\PaystubWriter::write()'s own per-row
     * transaction becomes a nested savepoint inside this one — safe
     * even under failure since Modules\Core\Support\TransactionSafetyNet
     * (Phase 4).
     *
     * @return list<Paystub>
     */
    public function confirm(CarbonImmutable $payDate): array
    {
        $preview = $this->preview($payDate);

        if ($preview->lines === []) {
            return [];
        }

        $actorId = Auth::id();

        return DB::transaction(function () use ($preview, $actorId): array {
            $created = [];

            foreach ($preview->lines as $line) {
                $created[] = $this->writer->write([
                    'user_id' => $line->userId,
                    'pay_date' => $preview->payDate->toDateString(),
                    'period_start' => $preview->periodStart->toDateString(),
                    'period_end' => $preview->periodEnd->toDateString(),
                    'tax_year' => $preview->taxYear,
                    'period_number' => $preview->periodNumber,
                    'employee_display_name_snapshot' => $line->displayName,
                    'hourly_wage_cents_snapshot' => Money::fromCents($line->hourlyWageCents),
                    'worked_minutes_snapshot' => $line->workedMinutes,
                    'regular_pay_cents' => Money::fromCents($line->regularPayCents),
                    'vacation_pay_cents' => Money::fromCents($line->vacationPayCents),
                    'gross_pay_cents' => Money::fromCents($line->result->grossPayCents),
                    'cpp1_cents' => Money::fromCents($line->result->cpp1Cents),
                    'cpp2_cents' => Money::fromCents($line->result->cpp2Cents),
                    'ei_cents' => Money::fromCents($line->result->eiCents),
                    'federal_tax_cents' => Money::fromCents($line->result->federalTaxCents),
                    'provincial_tax_cents' => Money::fromCents($line->result->provincialTaxCents),
                    'ytd_gross_cents' => Money::fromCents($line->result->ytdGrossCents),
                    'ytd_cpp1_cents' => Money::fromCents($line->result->ytdCpp1Cents),
                    'ytd_cpp2_cents' => Money::fromCents($line->result->ytdCpp2Cents),
                    'ytd_ei_cents' => Money::fromCents($line->result->ytdEiCents),
                    'reissue_of_paystub_id' => $line->reissueOfPaystubId,
                    'ytd_federal_tax_cents' => Money::fromCents($line->result->ytdFederalTaxCents),
                    'ytd_provincial_tax_cents' => Money::fromCents($line->result->ytdProvincialTaxCents),
                    'generated_at' => now(),
                    'generated_by' => $actorId,
                ], array_map(
                    // PaystubHoursReader's own return shape (work_hour_id/
                    // work_date/worked_minutes) isn't PaystubHourSource's
                    // column names (work_date_snapshot/worked_minutes_snapshot)
                    // — mapped once, here, rather than either contract
                    // shape leaking assumptions about the other's schema.
                    static fn (array $source): array => [
                        'work_hour_id' => $source['work_hour_id'],
                        'work_date_snapshot' => $source['work_date'],
                        'worked_minutes_snapshot' => $source['worked_minutes'],
                    ],
                    $line->sourceRows,
                ));
            }

            return $created;
        });
    }

    /**
     * @return list<int>
     */
    private function eligibleUserIds(CarbonImmutable $periodStart, CarbonImmutable $periodEnd): array
    {
        $withHours = $this->hours->userIdsWithHoursBetween($periodStart, $periodEnd);
        $active = $this->activeEmployees->active()->pluck('id')->all();

        return array_values(array_unique([...$withHours, ...$active]));
    }

    /**
     * @return array{gross: int, cpp1: int, cpp2: int, ei: int, federal: int, provincial: int}
     */
    private function priorYtdFor(int $userId, int $taxYear): array
    {
        // period_number is derived deterministically from the pay
        // date's own calendar position (Modules\Paystubs\ValueObjects\
        // PayPeriod), so ordering by it is exactly ordering by pay
        // date within a tax year — not a persisted counter that could
        // drift the way Source B's own did (findings §5).
        $prior = Paystub::query()
            ->where('user_id', $userId)
            ->where('tax_year', $taxYear)
            ->orderByDesc('period_number')
            ->first();

        if ($prior === null) {
            return ['gross' => 0, 'cpp1' => 0, 'cpp2' => 0, 'ei' => 0, 'federal' => 0, 'provincial' => 0];
        }

        return [
            'gross' => $prior->ytd_gross_cents->cents(),
            'cpp1' => $prior->ytd_cpp1_cents->cents(),
            'cpp2' => $prior->ytd_cpp2_cents->cents(),
            'ei' => $prior->ytd_ei_cents->cents(),
            'federal' => $prior->ytd_federal_tax_cents->cents(),
            'provincial' => $prior->ytd_provincial_tax_cents->cents(),
        ];
    }
}
