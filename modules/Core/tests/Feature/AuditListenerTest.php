<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Attributes\Audited;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;

/**
 * Throwaway fixture models, not real business models — Core's own tests
 * can't depend on Demo. This one deliberately has NO #[Audited]/
 * #[NotAudited] attribute and no per-model config of any kind: it is the
 * whole point of the redesign that this is still audited automatically.
 */
final class AuditListenerPlainWidget extends EloquentModel
{
    protected $table = 'audit_listener_plain_widgets';

    protected $fillable = ['name'];
}

#[Audited(AuditTier::Reference)]
final class AuditListenerReferenceWidget extends EloquentModel
{
    protected $table = 'audit_listener_reference_widgets';

    protected $fillable = ['name'];
}

final class AuditListenerSoftDeleteWidget extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'audit_listener_soft_delete_widgets';

    protected $fillable = ['name'];
}

beforeEach(function (): void {
    Schema::create('audit_listener_plain_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('audit_listener_reference_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('audit_listener_soft_delete_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
    });

    $this->actingAs(User::factory()->create(['store_id' => Store::factory()->create()->id]));
});

afterEach(function (): void {
    Schema::dropIfExists('audit_listener_plain_widgets');
    Schema::dropIfExists('audit_listener_reference_widgets');
    Schema::dropIfExists('audit_listener_soft_delete_widgets');
});

test('a model with no attribute and no config is audited on create as Operational', function (): void {
    $widget = AuditListenerPlainWidget::query()->create(['name' => 'Widget']);

    $audit = Audit::query()
        ->where('subject_type', AuditListenerPlainWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'created')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->tier)->toBe(AuditTier::Operational)
        ->and($audit->changes)->toHaveKey('name')
        ->and($audit->changes['name']['old'])->toBeNull()
        ->and($audit->changes['name']['new'])->toBe('Widget');
});

test('a model with no attribute and no config is audited on update as Operational', function (): void {
    $widget = AuditListenerPlainWidget::query()->create(['name' => 'Widget']);
    $widget->update(['name' => 'Renamed']);

    $audit = Audit::query()
        ->where('subject_type', AuditListenerPlainWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'updated')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->tier)->toBe(AuditTier::Operational)
        ->and($audit->changes['name']['old'])->toBe('Widget')
        ->and($audit->changes['name']['new'])->toBe('Renamed');
});

test('a model with no attribute and no config is audited on delete as Operational', function (): void {
    $widget = AuditListenerPlainWidget::query()->create(['name' => 'Widget']);
    $widget->delete();

    $audit = Audit::query()
        ->where('subject_type', AuditListenerPlainWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'deleted')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->tier)->toBe(AuditTier::Operational);
});

test('a save that changes nothing writes no audit row', function (): void {
    $widget = AuditListenerPlainWidget::query()->create(['name' => 'Widget']);
    $countAfterCreate = Audit::query()->count();

    $widget->name = 'Widget'; // same value — no real change
    $widget->save();

    expect(Audit::query()->count())->toBe($countAfterCreate);
});

test('a Reference-tier model logs the event but no field diffs', function (): void {
    $widget = AuditListenerReferenceWidget::query()->create(['name' => 'Ref']);

    $audit = Audit::query()
        ->where('subject_type', AuditListenerReferenceWidget::class)
        ->where('subject_id', $widget->id)
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->tier)->toBe(AuditTier::Reference)
        ->and($audit->changes)->toBeNull();
});

test('soft delete, restore, and force delete are three distinct events with no duplicate updated row', function (): void {
    $widget = AuditListenerSoftDeleteWidget::query()->create(['name' => 'Trash me']);

    $widget->delete();
    $widget->restore();
    $widget->forceDelete();

    $events = Audit::query()
        ->where('subject_type', AuditListenerSoftDeleteWidget::class)
        ->where('subject_id', $widget->id)
        ->pluck('event');

    expect($events)->toContain('created')
        ->and($events)->toContain('deleted')
        ->and($events)->toContain('restored')
        ->and($events)->toContain('force_deleted')
        // restore() performs a genuine ->save() internally (deleted_at ->
        // null) — deleted_at is globally excluded from diffs specifically
        // so that save doesn't *also* log a redundant "updated" row
        // alongside the dedicated "restored" event.
        ->and($events->filter(fn (string $event): bool => $event === 'updated'))->toHaveCount(0);
});
