<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Support\Migrations\TimezoneColumnShifter;

/**
 * Phase 0 timezone cutover (CLAUDE.md non-negotiable #6,
 * .claude/rules/datetime.md) — Demo's own tables. Converts every
 * `timestamp` column here from UTC internal storage to a literal
 * Alberta-local `datetime`. See
 * Modules\Core\Support\Migrations\TimezoneColumnShifter's own docblock
 * for the full reasoning and mechanism.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const TABLES = [
        'demo_items' => ['created_at', 'updated_at', 'deleted_at'],
        'demo_expenses' => ['created_at', 'updated_at', 'deleted_at'],
        'demo_expense_line_items' => ['created_at', 'updated_at', 'deleted_at'],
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
