<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces spatie/laravel-permission's role/permission tables (removed —
 * see .claude/rules/authorization.md) with a single `role` column backed
 * by Modules\Core\Enums\Role, plus `is_active` for the login-blocking
 * safety rail. The literal 'staff' default mirrors Role::Staff->value —
 * migrations in this app don't couple to app-level enum classes for
 * defaults (see stores/audits migrations), so this stays a plain string.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('staff')->after('store_id');
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
