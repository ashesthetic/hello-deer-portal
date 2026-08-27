<?php

declare(strict_types=1);

namespace Modules\WorkHours\Enums;

/**
 * Where a WorkHour row's worked_minutes figure came from. Provenance
 * only — never the flag that says whether a row has since been hand-
 * corrected; that's WorkHour::isAdjusted() (driven by adjusted_at), kept
 * deliberately separate so a row can be Schedule-sourced *and*
 * adjusted at the same time. See .claude/rules/derived-records.md.
 */
enum WorkHourSource: string
{
    case Schedule = 'schedule';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Schedule => 'Pushed from schedule',
            self::Manual => 'Manual entry',
        };
    }
}
