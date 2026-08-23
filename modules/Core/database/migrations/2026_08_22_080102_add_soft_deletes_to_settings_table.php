<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retrofit — Modules\Core\Models\Setting now uses
 * Modules\Core\Concerns\SoftDeletes, per the universal soft-delete rule
 * (.claude/rules/soft-deletes.md). `key` had a plain unique() — a trashed
 * row would block reusing that key, so it's replaced with
 * Blueprint::uniqueActive() (active rows only). softDeletes() must run
 * before uniqueActive() in this same migration — the generated shadow
 * column it adds references deleted_at.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropUnique(['key']);
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->uniqueActive('key');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropUnique(['key', 'key_active_uid']);
            $table->dropColumn('key_active_uid');
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
            $table->unique('key');
        });
    }
};
