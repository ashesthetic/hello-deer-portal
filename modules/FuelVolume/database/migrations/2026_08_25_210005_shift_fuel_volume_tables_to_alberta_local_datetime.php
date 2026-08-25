<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Support\Migrations\TimezoneColumnShifter;

/**
 * Phase 0 timezone cutover (CLAUDE.md non-negotiable #6,
 * .claude/rules/datetime.md) — FuelVolume's own tables. Converts every
 * `timestamp` column here from UTC internal storage to a literal
 * Alberta-local `datetime`. `business_date` (on fuel_volume_entries) is
 * untouched — it's a plain DATE column with no time-of-day or zone
 * component, already the correct Alberta calendar date. See
 * Modules\Core\Support\Migrations\TimezoneColumnShifter's own docblock
 * for the full reasoning and mechanism.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const TABLES = [
        'fuel_volume_entries' => ['created_at', 'updated_at', 'deleted_at'],
        'fuel_volume_entry_deliveries' => ['created_at', 'updated_at', 'deleted_at'],
        'fuel_volume_entry_grades' => ['created_at', 'updated_at', 'deleted_at'],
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
