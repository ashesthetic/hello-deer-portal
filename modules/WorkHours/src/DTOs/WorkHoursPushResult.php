<?php

declare(strict_types=1);

namespace Modules\WorkHours\DTOs;

use Modules\WorkHours\Enums\WorkHoursPushOutcome;

/**
 * The outcome of WorkHoursPushService::apply() — counts by outcome, so
 * the confirmation result is "14 created, 3 updated, 2 skipped as
 * adjusted", never a bare "saved", per the brief's own requirement.
 */
final class WorkHoursPushResult
{
    /**
     * @param  array<string, int>  $counts  keyed by WorkHoursPushOutcome::value
     */
    public function __construct(
        public readonly array $counts,
        public readonly bool $overrideUsed,
    ) {}

    public function summary(): string
    {
        $labels = [
            WorkHoursPushOutcome::Create->value => 'created',
            WorkHoursPushOutcome::Update->value => 'updated',
            WorkHoursPushOutcome::Unchanged->value => 'unchanged',
            // When overrideUsed is true, every SkippedAdjusted-outcome
            // entry was actually overwritten, not skipped — apply()
            // itself decides that per row (see WorkHoursPushService::
            // apply()'s own match arm), this only relabels the count so
            // the one-sentence result doesn't say "skipped" about a row
            // that was just overwritten.
            WorkHoursPushOutcome::SkippedAdjusted->value => $this->overrideUsed ? 'overridden (were hand-adjusted)' : 'skipped as adjusted',
            WorkHoursPushOutcome::SkippedNoShifts->value => 'skipped (no shifts)',
            WorkHoursPushOutcome::SkippedFuture->value => 'skipped (future date)',
        ];

        $parts = [];

        foreach ($labels as $key => $label) {
            $count = $this->counts[$key] ?? 0;

            if ($count > 0) {
                $parts[] = "{$count} {$label}";
            }
        }

        return $parts === [] ? 'Nothing to push.' : implode(', ', $parts).'.';
    }
}
