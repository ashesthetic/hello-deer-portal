<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * DemoItem moved to Modules\Core\Concerns\SoftDeletes (from the bare
 * Illuminate trait) — see .claude/rules/soft-deletes.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('demo_items', function (Blueprint $table): void {
            $table->foreignId('deleted_by')->nullable()->after('deleted_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('demo_items', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('deleted_by');
        });
    }
};
