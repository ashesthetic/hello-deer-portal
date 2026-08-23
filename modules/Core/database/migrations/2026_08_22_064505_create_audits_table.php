<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Append-only — see Modules\Core\Listeners\AuditEloquentEvents and
 * docs/adr/0003-money-and-audit-trail.md. No foreign key on
 * subject_type/subject_id (polymorphic across every module's models); no
 * soft deletes here — you don't soft-delete an audit trail.
 *
 * Edited in place (ADR 0004, then again for the `reason` column added by
 * ADR 0005/soft deletes) rather than a rename migration — this file
 * previously created auditable_type/auditable_id/action/actor_id. If a
 * database already ran an older version of this migration (e.g. a local
 * dev DB from before ADR 0004 or 0005), Laravel won't re-run it just
 * because the file changed: drop the `audits` table, delete its row from
 * the `migrations` table, then `php artisan migrate` again. Confirmed
 * necessary and done for this repo's own local dev DB during that work.
 *
 * One row per audit event, written by the global eloquent.* listener
 * (present and future models, no per-model opt-in) plus
 * Modules\Core\Models\Audit::snapshot() for settlement snapshots. See
 * .claude/rules/auditing.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audits', function (Blueprint $table): void {
            $table->id();
            $table->uuid('correlation_id')->index();
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id');
            $table->string('subject_label');
            $table->string('tier'); // financial|operational|reference
            $table->string('event'); // created|updated|deleted|restored|force_deleted|settled|...
            $table->string('source'); // web|api|console|queue
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('user_name')->nullable();
            $table->string('user_role')->nullable();
            $table->foreignId('store_id')->nullable()->constrained();
            $table->json('changes')->nullable(); // null for Reference tier — event + actor only
            $table->string('reason')->nullable(); // Financial-tier deletion reason — see .claude/rules/soft-deletes.md
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index(['subject_type', 'subject_id', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audits');
    }
};
