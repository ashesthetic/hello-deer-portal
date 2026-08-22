<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which store a staff member is assigned to — read by
 * Modules\Core\Services\CurrentStoreResolver. Nullable: a user with no
 * assignment falls back to config('core.default_store_id'). Deliberately
 * NOT part of the framework's own users migration (0001_01_01_...) —
 * that file stays untouched; this is Core's addition, run after `stores`
 * exists.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('store_id')->nullable()->after('id')->constrained();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('store_id');
        });
    }
};
