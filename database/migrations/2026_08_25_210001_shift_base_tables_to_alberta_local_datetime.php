<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Modules\Core\Support\Migrations\TimezoneColumnShifter;

/**
 * Phase 0 timezone cutover (CLAUDE.md non-negotiable #6,
 * .claude/rules/datetime.md) — the base/framework tables this app's own
 * root migrations created, not owned by any module. Converts every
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
        'users' => ['created_at', 'updated_at', 'deleted_at', 'email_verified_at'],
        'password_reset_tokens' => ['created_at'],
        'failed_jobs' => ['failed_at'],
        'personal_access_tokens' => ['created_at', 'updated_at', 'last_used_at', 'expires_at'],
    ];

    public function up(): void
    {
        foreach (self::TABLES as $table => $columns) {
            // password_reset_tokens has no `id` column — its primary
            // key is `email`.
            TimezoneColumnShifter::toLocalDatetime($table, $columns, $table === 'password_reset_tokens' ? 'email' : 'id');
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table => $columns) {
            TimezoneColumnShifter::toUtcTimestamp($table, $columns, $table === 'password_reset_tokens' ? 'email' : 'id');
        }
    }
};
