<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * TEST-ONLY. pb_departments is an externally owned table (see
 * docs/external-tables.md) — this portal never creates it, alters it,
 * or seeds it in any real environment. Local dev's own `portal_dev`
 * database already has the real, manually-imported table (mirroring
 * exactly how production gets it), so this migration is a no-op there
 * too, not just in production — the only environment it actually
 * creates anything in is `testing` (SQLite in-memory, wiped fresh
 * every run per phpunit.xml), so Modules\Entry\Database\Factories\
 * DepartmentFactory and the feature test suite have a real table to
 * work against. Schema below was built from a live SHOW CREATE TABLE
 * against the real table, not guessed — see docs/external-tables.md
 * for the full introspection output. department_number (not a
 * surrogate id) is the table's genuine primary key.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::create('pb_departments', function (Blueprint $table): void {
            $table->string('department_number', 6)->primary();
            $table->string('description', 18);
            $table->boolean('shift_report_flag')->default(false);
            $table->boolean('sales_summary_report')->default(false);
            $table->string('owner', 100)->nullable();
            $table->boolean('bt9000_inventory_control')->nullable();
            $table->string('conexxus_product_code', 10)->nullable();
            $table->boolean('gift_card_department')->nullable();
            $table->unsignedTinyInteger('age_requirements')->nullable();
            $table->string('default_item', 13)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        if (! app()->environment('testing')) {
            return;
        }

        Schema::dropIfExists('pb_departments');
    }
};
