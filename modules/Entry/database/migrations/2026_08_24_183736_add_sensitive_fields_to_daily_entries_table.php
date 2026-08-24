<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Three register-override counts — not part of the ordinary till
 * reconciliation, and deliberately gated tighter than the rest of this
 * table: super_admin only, both to view and to edit
 * (view-daily-data-sensitive/manage-daily-data-sensitive,
 * modules/Entry/config/entry.php), one tier above the Role::Admin floor
 * every other Daily Data field/action uses. Plain unsigned counts, never
 * negative — same shape as total_transactions/fuel_transactions/
 * store_transactions above them on this same table. Always `nullable`
 * regardless of draft/complete status (unlike most of this table's
 * fields) — a super admin filling in the rest of an entry doesn't
 * necessarily have void/key-override data on hand every time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_entries', function (Blueprint $table): void {
            $table->unsignedInteger('void_transaction_count')->default(0)->after('store_transactions');
            $table->unsignedInteger('undo_key_hits')->default(0)->after('void_transaction_count');
            $table->unsignedInteger('clear_key_hits')->default(0)->after('undo_key_hits');
        });
    }

    public function down(): void
    {
        Schema::table('daily_entries', function (Blueprint $table): void {
            $table->dropColumn(['void_transaction_count', 'undo_key_hits', 'clear_key_hits']);
        });
    }
};
