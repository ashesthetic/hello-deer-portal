<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Retrofit — App\Models\User now uses Modules\Core\Concerns\SoftDeletes,
 * per the universal soft-delete rule (.claude/rules/soft-deletes.md).
 * `email` had a plain unique() — a trashed user's email would block
 * re-registering it — replaced with Blueprint::uniqueActive() (active
 * rows only). softDeletes() must run before uniqueActive() in this same
 * migration. deleted_by is self-referencing (an admin's own user row),
 * nullable, nullOnDelete — deleting the deleter is never blocked by this.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email']);
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
            $table->uniqueActive('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email', 'email_active_uid']);
            $table->dropColumn('email_active_uid');
            $table->dropConstrainedForeignId('deleted_by');
            $table->dropSoftDeletes();
            $table->unique('email');
        });
    }
};
