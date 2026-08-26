<?php

declare(strict_types=1);

namespace Modules\Employee\Enums;

/**
 * A schedule's draft/published lifecycle — see
 * Modules\Employee\Services\ScheduleService::publish() (Phase 3).
 * `Draft` is invisible to staff (SchedulePolicy denies it outright, not
 * a 403 on a visible link); `Published` is what staff+ see as "the
 * schedule" for that week.
 */
enum ScheduleStatus: string
{
    case Draft = 'draft';
    case Published = 'published';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Published => 'Published',
        };
    }

    /**
     * Full Tailwind bg/text/ring class triplet for a status badge — same
     * fixed-string-per-case pattern as Role::badge()/EmploymentStatus::badge(),
     * never a dynamically interpolated Tailwind class.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Published => 'bg-green-50 text-green-700 ring-green-600/20',
        };
    }
}
