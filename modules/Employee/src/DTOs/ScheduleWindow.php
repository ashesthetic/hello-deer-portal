<?php

declare(strict_types=1);

namespace Modules\Employee\DTOs;

/**
 * Everything a cross-module caller needs to enforce "must be published"
 * / "dates must fall within this week" against a schedule, without ever
 * touching Modules\Employee\Models\Schedule directly — see
 * Modules\Employee\Contracts\ScheduleHoursReader.
 */
final class ScheduleWindow
{
    /**
     * @param  string  $weekStartDate  the week's Monday, 'Y-m-d' — feed
     *                                 straight into
     *                                 Modules\Core\ValueObjects\ScheduleWeek::for()
     *                                 to get the full week (contains(),
     *                                 endDate(), ...) rather than
     *                                 re-deriving Monday math at the
     *                                 call site.
     */
    public function __construct(
        public readonly bool $isPublished,
        public readonly string $weekStartDate,
    ) {}
}
