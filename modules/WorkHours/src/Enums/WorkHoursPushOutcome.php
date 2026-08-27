<?php

declare(strict_types=1);

namespace Modules\WorkHours\Enums;

/**
 * Every status a (user_id, date) pair can land on when
 * Modules\WorkHours\Services\WorkHoursPushService plans a push —
 * preview() and apply() share the exact same plan, so what the
 * confirmation screen shows is exactly what apply() will do.
 */
enum WorkHoursPushOutcome: string
{
    case Create = 'create';
    case Update = 'update';
    case Unchanged = 'unchanged';
    case SkippedAdjusted = 'skipped_adjusted';
    case SkippedNoShifts = 'skipped_no_shifts';
    case SkippedFuture = 'skipped_future';

    public function label(): string
    {
        return match ($this) {
            self::Create => 'Will be created',
            self::Update => 'Will be updated',
            self::Unchanged => 'Already up to date',
            self::SkippedAdjusted => 'Skipped — hand-adjusted',
            self::SkippedNoShifts => 'Skipped — no shifts scheduled',
            self::SkippedFuture => 'Skipped — future date',
        };
    }
}
