<?php

declare(strict_types=1);

namespace Modules\Paystubs\Enums;

/**
 * Whether a pay date's paystubs are fully generated — computed by
 * comparing generated-row count against eligible-employee count
 * (Modules\Paystubs\Services\PaystubGenerationService::pendingPayDates()),
 * never a stored column, per docs/payroll/phase-1-plan.md decision 8.
 */
enum PayDateStatus: string
{
    case NotStarted = 'not_started';
    case Partial = 'partial';
    case Complete = 'complete';

    public function label(): string
    {
        return match ($this) {
            self::NotStarted => 'Not started',
            self::Partial => 'Partial',
            self::Complete => 'Complete',
        };
    }

    /** Tailwind badge classes, matching ScheduleStatus::badge()'s own shape. */
    public function badge(): string
    {
        return match ($this) {
            self::NotStarted => 'bg-gray-100 text-gray-700 ring-gray-500/20',
            self::Partial => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Complete => 'bg-green-50 text-green-700 ring-green-600/20',
        };
    }
}
