<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Support\Migrations\TimezoneColumnShifter;

/**
 * Phase 0 timezone cutover (CLAUDE.md non-negotiable #6,
 * .claude/rules/datetime.md) — Core's own tables. Converts every
 * `timestamp` column here from UTC internal storage to a literal
 * Alberta-local `datetime`. `audits.created_at` shifts too: the audit
 * trail's read paths already order by `id`, not by timestamp (see
 * AuditLogController/AuditHistoryController), so this shift cannot
 * reorder audit history. See
 * Modules\Core\Support\Migrations\TimezoneColumnShifter's own docblock
 * for the full reasoning and mechanism.
 */
return new class extends Migration
{
    /**
     * @var array<string, list<string>>
     */
    private const TABLES = [
        'stores' => ['created_at', 'updated_at', 'deleted_at'],
        'tax_rates' => ['created_at', 'updated_at', 'deleted_at'],
        'settings' => ['created_at', 'updated_at', 'deleted_at'],
        'audits' => ['created_at'],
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
