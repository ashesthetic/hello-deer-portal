<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;

/**
 * No #[Audited] attribute, no $auditRedact — a column matching one of
 * config('audit.redact_patterns') globally is masked without the model
 * declaring anything.
 */
final class AuditRedactionWidget extends EloquentModel
{
    protected $table = 'audit_redaction_widgets';

    protected $fillable = ['name', 'account_password', 'api_key'];
}

beforeEach(function (): void {
    Schema::create('audit_redaction_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->string('account_password')->nullable();
        $table->string('api_key')->nullable();
        $table->timestamps();
    });

    $this->actingAs(User::factory()->create(['store_id' => Store::factory()->create()->id]));
});

afterEach(function (): void {
    Schema::dropIfExists('audit_redaction_widgets');
});

test('a column matching a redaction pattern is masked on a model that never declared it', function (): void {
    $widget = AuditRedactionWidget::query()->create([
        'name' => 'Widget',
        'account_password' => 'super-secret',
        'api_key' => 'sk-live-12345',
    ]);

    $audit = Audit::query()
        ->where('subject_type', AuditRedactionWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'created')
        ->firstOrFail();

    $placeholder = config('audit.redacted_placeholder');

    expect($audit->changes['name']['new'])->toBe('Widget')
        ->and($audit->changes['account_password']['new'])->toBe($placeholder)
        ->and($audit->changes['api_key']['new'])->toBe($placeholder)
        // the raw secret value must never actually reach the audits table
        ->and(json_encode($audit->changes))->not->toContain('super-secret')
        ->and(json_encode($audit->changes))->not->toContain('sk-live-12345');
});

test('globally excluded columns never appear in a diff at all', function (): void {
    $widget = AuditRedactionWidget::query()->create(['name' => 'Widget']);
    $widget->touch(); // bumps updated_at only

    $audit = Audit::query()
        ->where('subject_type', AuditRedactionWidget::class)
        ->where('subject_id', $widget->id)
        ->where('event', 'updated')
        ->first();

    // touch() only changes updated_at, which is globally excluded — an
    // empty diff writes nothing at all.
    expect($audit)->toBeNull();
});
