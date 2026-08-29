<?php

declare(strict_types=1);

namespace Modules\Paystubs\DTOs;

use Modules\Paystubs\ValueObjects\PaystubCalculationResult;

/**
 * One employee's row on the preview page — everything needed to both
 * render it and, on confirm, persist it without recomputing anything
 * differently (Modules\Paystubs\Services\PaystubGenerationService::confirm()
 * rebuilds this same shape fresh rather than trusting anything echoed
 * back from the browser, the same "never trust the client" guarantee
 * Modules\WorkHours\Services\WorkHoursPushService::apply() already
 * makes for its own preview/apply pair).
 *
 * @property list<array{work_hour_id: int, work_date: string, worked_minutes: int}> $sourceRows
 */
final class PaystubPreviewLine
{
    /**
     * @param  list<array{work_hour_id: int, work_date: string, worked_minutes: int}>  $sourceRows
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $displayName,
        public readonly int $hourlyWageCents,
        public readonly int $workedMinutes,
        public readonly int $regularPayCents,
        public readonly int $vacationPayCents,
        public readonly PaystubCalculationResult $result,
        public readonly array $sourceRows,
        /**
         * Set when a voided paystub already occupies this employee's
         * slot for this pay date — this line is a reissue, not a
         * fresh generation, and the preview page shows that plainly
         * rather than letting it happen silently (docs/payroll/
         * phase-1-plan.md decision 3; the Phase 7 brief's own
         * "must not happen silently" requirement).
         */
        public readonly ?int $reissueOfPaystubId = null,
    ) {}
}
