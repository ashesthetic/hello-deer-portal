<?php

declare(strict_types=1);

namespace Modules\Employee\DTOs;

/**
 * ScheduleService::copyFromWeek()'s return value — reports what was
 * skipped rather than copying quietly, per the brief's own "this is the
 * feature that makes weekly scheduling bearable — it is not optional"
 * framing of both the copy itself and its reporting.
 */
final class CopyWeekResult
{
    /**
     * @param  list<int>  $skippedUserIds  employees no longer active, whose shifts were not copied
     */
    public function __construct(
        public readonly int $copiedCount,
        public readonly array $skippedUserIds,
    ) {}
}
