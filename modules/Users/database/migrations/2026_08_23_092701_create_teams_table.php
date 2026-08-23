<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Backs Modules\Users\Models\Team — a lookup/org-structure table, not
 * per-store business data (the same reasoning `settings` and `tax_rates`
 * already document), so no store_id here. Owned by Users (its only real
 * consumer); menu-nested under a "Tools" label with no Tools module
 * behind it — see docs/adr/0006-users-and-employee-confidential.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teams', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uniqueActive('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teams');
    }
};
