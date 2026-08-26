<?php

declare(strict_types=1);

namespace Modules\Core\Support\Migrations;

use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One-time data-migration helper for the Phase 0 timezone cutover (see
 * .claude/rules/datetime.md and CLAUDE.md non-negotiable #6) — not part
 * of the app's runtime date/time funnel (Modules\Core\Support\AppDate
 * stays that). Every affected table's own migration calls this once,
 * per .claude/rules/migrations.md's "a migration lives in the module
 * that owns the table" rule — this class is the shared mechanism, each
 * migration still owns its own table's call.
 *
 * Before this migration: every affected column is a MySQL `timestamp`,
 * genuinely storing a UTC instant (MySQL converts a `timestamp` value
 * between its true internal UTC storage and the connection's session
 * timezone on every read/write). After: a MySQL `datetime`, storing the
 * literal Alberta wall-clock string with zero session-timezone
 * conversion, ever again — see config/database.php's own comment on why
 * `datetime` was chosen over pinning a named-zone session (this MySQL
 * server, and possibly others this app runs on, has no IANA timezone
 * tables loaded).
 *
 * `SET SESSION time_zone = '+00:00'` is issued explicitly, deliberately
 * not relying on config('database.connections.mysql.timezone') (which
 * is now unset) or the server's own SYSTEM default — this migration
 * needs a known, fixed reference frame to read the *old* `timestamp`
 * column's true UTC value correctly, regardless of how any given server
 * happens to be configured. Every row's value is then explicitly
 * overwritten with the freshly computed one after the column's type
 * changes, so whatever implicit conversion MySQL's own ALTER TABLE
 * performs along the way is made irrelevant — never relied upon.
 *
 * DST-aware per row via Carbon's own setTimezone(), never a flat
 * offset — Alberta alternates MST/MDT, so a flat six- or seven-hour
 * shift applied to every row would be wrong for half of them.
 *
 * `SET SESSION time_zone` is MySQL-only syntax (SQLite has no session
 * timezone concept at all — every column is stored as literal text
 * regardless of type) — guarded on the connection driver so this class
 * still runs cleanly against the SQLite in-memory connection tests use
 * (see CLAUDE.local.md), where every migrated table starts empty and
 * there is nothing to shift regardless.
 */
final class TimezoneColumnShifter
{
    private function __construct()
    {
        // Static-only.
    }

    /**
     * A migration's up(): converts $columns on $table from `timestamp`
     * (UTC internal storage) to `datetime` (literal Alberta wall-clock
     * storage). $keyColumn defaults to 'id' — pass the real primary key
     * for a table that doesn't use one (e.g. 'email' for
     * password_reset_tokens).
     *
     * @param  list<string>  $columns
     */
    public static function toLocalDatetime(string $table, array $columns, string $keyColumn = 'id'): void
    {
        self::pinMysqlSessionToUtc();

        $shifted = self::computeShift($table, $columns, $keyColumn, 'UTC', 'America/Edmonton');

        Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
            foreach ($columns as $column) {
                $blueprint->dateTime($column)->nullable()->change();
            }
        });

        self::applyShift($table, $keyColumn, $shifted);
    }

    /**
     * A migration's down(): the inverse of toLocalDatetime().
     *
     * @param  list<string>  $columns
     */
    public static function toUtcTimestamp(string $table, array $columns, string $keyColumn = 'id'): void
    {
        $shifted = self::computeShift($table, $columns, $keyColumn, 'America/Edmonton', 'UTC');

        Schema::table($table, function (Blueprint $blueprint) use ($columns): void {
            foreach ($columns as $column) {
                $blueprint->timestamp($column)->nullable()->change();
            }
        });

        self::pinMysqlSessionToUtc();

        self::applyShift($table, $keyColumn, $shifted);
    }

    private static function pinMysqlSessionToUtc(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("SET SESSION time_zone = '+00:00'");
        }
    }

    /**
     * @param  list<string>  $columns
     * @return array<int|string, array<string, string>>
     */
    private static function computeShift(string $table, array $columns, string $keyColumn, string $from, string $to): array
    {
        $shifted = [];

        DB::table($table)
            ->select(array_merge([$keyColumn], $columns))
            ->orderBy($keyColumn)
            ->chunk(500, function ($rows) use ($keyColumn, $columns, $from, $to, &$shifted): void {
                foreach ($rows as $row) {
                    foreach ($columns as $column) {
                        $value = $row->{$column};

                        if ($value === null) {
                            continue;
                        }

                        $shifted[$row->{$keyColumn}][$column] = CarbonImmutable::createFromFormat('Y-m-d H:i:s', $value, $from)
                            ->setTimezone($to)
                            ->format('Y-m-d H:i:s');
                    }
                }
            });

        return $shifted;
    }

    /**
     * @param  array<int|string, array<string, string>>  $shifted
     */
    private static function applyShift(string $table, string $keyColumn, array $shifted): void
    {
        foreach ($shifted as $key => $values) {
            // A one-time schema-level data migration correcting a column's
            // stored representation of the same instant, not a business
            // event — the same "documented data migration" exception
            // .claude/rules/auditing.md's bulk-op ban already carves out.
            DB::table($table)->where($keyColumn, $key)->update($values); // check-conventions-ignore: documented data migration, see .claude/rules/auditing.md
        }
    }
}
