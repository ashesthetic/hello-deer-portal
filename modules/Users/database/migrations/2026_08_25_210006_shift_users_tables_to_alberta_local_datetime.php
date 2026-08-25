<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Support\Migrations\TimezoneColumnShifter;

/**
 * Phase 0 timezone cutover (CLAUDE.md non-negotiable #6,
 * .claude/rules/datetime.md) — Users' own tables (`teams` and
 * `employee_confidential`; the `users` table itself is root-owned and
 * shifted by database/migrations/2026_08_25_210001_...). Converts every
 * `timestamp` column here from UTC internal storage to a literal
 * Alberta-local `datetime`. `status_expiry_date` (on
 * employee_confidential) is untouched — it's a plain DATE column with
 * no time-of-day or zone component. See
 * Modules\Core\Support\Migrations\TimezoneColumnShifter's own docblock
 * for the full reasoning and mechanism.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const TABLES = [
        'teams' => ['created_at', 'updated_at', 'deleted_at'],
        'employee_confidential' => ['created_at', 'updated_at', 'deleted_at'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $columns) {
            TimezoneColumnShifter::toLocalDatetime($table, $columns);
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table => $columns) {
            TimezoneColumnShifter::toUtcTimestamp($table, $columns);
        }
    }
};
