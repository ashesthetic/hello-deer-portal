<?php

declare(strict_types=1);

namespace Modules\WorkHours\DTOs;

use Modules\WorkHours\Enums\WorkHoursPushOutcome;

/**
 * One (user_id, date) pair's plan — plain data, not an Eloquent model,
 * so it serializes cleanly to JSON for Phase 3's preview response.
 * existingMinutes/incomingMinutes are both raw minute counts (never a
 * Duration instance) for the same reason.
 */
final class WorkHoursPushPlanEntry
{
    public function __construct(
        public readonly int $userId,
        public readonly string $employeeName,
        public readonly string $date,
        public readonly WorkHoursPushOutcome $outcome,
        public readonly ?int $existingMinutes,
        public readonly ?int $incomingMinutes,
    ) {}
}
