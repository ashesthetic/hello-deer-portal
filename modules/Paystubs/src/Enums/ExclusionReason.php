<?php

declare(strict_types=1);

namespace Modules\Paystubs\Enums;

/**
 * Why a candidate employee was excluded from a generation run — shown
 * visibly on the preview page (docs/payroll/phase-1-plan.md decision 2
 * and the Phase 6 brief's own "never silently dropped" requirement),
 * never just a count.
 */
enum ExclusionReason: string
{
    case ZeroHours = 'zero_hours';
    case MissingWage = 'missing_wage';

    public function label(): string
    {
        return match ($this) {
            self::ZeroHours => 'No hours recorded this period',
            self::MissingWage => 'No hourly wage on file',
        };
    }
}
