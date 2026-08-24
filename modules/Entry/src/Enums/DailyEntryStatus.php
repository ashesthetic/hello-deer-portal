<?php

declare(strict_types=1);

namespace Modules\Entry\Enums;

/**
 * A daily entry's completeness — distinct from soft-deletion. Draft
 * skips completeness validation on save (types and the
 * (store_id, business_date) uniqueness constraint still apply); only
 * Complete entries feed reports. See modules/Entry's DailyEntryService
 * (Phase 2) for where the distinction is enforced.
 */
enum DailyEntryStatus: string
{
    case Draft = 'draft';
    case Complete = 'complete';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::Complete => 'Complete',
        };
    }

    /**
     * Full Tailwind bg/text/ring class triplet for a status badge — same
     * fixed-string-per-case pattern as Role::badge().
     */
    public function badge(): string
    {
        return match ($this) {
            self::Draft => 'bg-gray-50 text-gray-700 ring-gray-600/20',
            self::Complete => 'bg-green-50 text-green-700 ring-green-600/20',
        };
    }
}
