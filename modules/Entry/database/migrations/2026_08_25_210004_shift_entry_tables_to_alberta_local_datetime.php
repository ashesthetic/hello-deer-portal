<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Support\Migrations\TimezoneColumnShifter;

/**
 * Phase 0 timezone cutover (CLAUDE.md non-negotiable #6,
 * .claude/rules/datetime.md) — Entry's own tables. Converts every
 * `timestamp` column here from UTC internal storage to a literal
 * Alberta-local `datetime`. `business_date` (on daily_entries) is
 * untouched — it's a plain DATE column with no time-of-day or zone
 * component, already the correct Alberta calendar date. `pb_departments`
 * is untouched too — it's a `_for_testing_only` mirror of an externally
 * owned table, recreated fresh by every test run, with no persistent
 * data to migrate. See
 * Modules\Core\Support\Migrations\TimezoneColumnShifter's own docblock
 * for the full reasoning and mechanism.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const TABLES = [
        'sections' => ['created_at', 'updated_at', 'deleted_at'],
        'section_department' => ['created_at', 'updated_at'],
        'daily_entries' => ['created_at', 'updated_at', 'deleted_at'],
        'daily_entry_shifts' => ['created_at', 'updated_at', 'deleted_at'],
        'daily_entry_card_transactions' => ['created_at', 'updated_at', 'deleted_at'],
        'daily_entry_category_sales' => ['created_at', 'updated_at', 'deleted_at'],
        'daily_entry_section_totals' => ['created_at', 'updated_at', 'deleted_at'],
        'daily_entry_fuel_sales' => ['created_at', 'updated_at', 'deleted_at'],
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
