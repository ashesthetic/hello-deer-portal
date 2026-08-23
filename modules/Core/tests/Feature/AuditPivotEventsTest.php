<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\AuditsPivotChanges;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;

/**
 * attach()/detach()/sync() fire no Eloquent model events in this Laravel
 * version (confirmed — no Pivot*Attached/Detached/Synced event classes
 * exist), so they can't be picked up by the global listener on their
 * own. AuditsPivotChanges's wrappers are the sanctioned way to get a
 * pivot change into the parent's history — see .claude/rules/auditing.md.
 */
#[Audited(AuditTier::Operational)]
final class AuditPivotParent extends EloquentModel
{
    use AuditsPivotChanges;

    protected $table = 'audit_pivot_parents';

    protected $fillable = ['name'];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(AuditPivotTag::class, 'audit_pivot_parent_tag', 'parent_id', 'tag_id');
    }
}

final class AuditPivotTag extends EloquentModel
{
    protected $table = 'audit_pivot_tags';

    protected $fillable = ['name'];
}

beforeEach(function (): void {
    Schema::create('audit_pivot_parents', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('audit_pivot_tags', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    Schema::create('audit_pivot_parent_tag', function ($table): void {
        $table->foreignId('parent_id');
        $table->foreignId('tag_id');
    });

    $this->actingAs(User::factory()->create(['store_id' => Store::factory()->create()->id]));
});

afterEach(function (): void {
    Schema::dropIfExists('audit_pivot_parent_tag');
    Schema::dropIfExists('audit_pivot_tags');
    Schema::dropIfExists('audit_pivot_parents');
});

test('a plain ->attach() call is not audited — the gap this trait exists to close', function (): void {
    $parent = AuditPivotParent::query()->create(['name' => 'Parent']);
    $tag = AuditPivotTag::query()->create(['name' => 'Tag']);
    $countBefore = Audit::query()->count();

    $parent->tags()->attach($tag->id);

    expect(Audit::query()->count())->toBe($countBefore);
});

test('auditedAttach() on a many-to-many appears in the parent\'s history', function (): void {
    $parent = AuditPivotParent::query()->create(['name' => 'Parent']);
    $tag = AuditPivotTag::query()->create(['name' => 'Tag']);

    $parent->auditedAttach($parent->tags(), $tag->id);

    $audit = Audit::query()
        ->where('subject_type', AuditPivotParent::class)
        ->where('subject_id', $parent->id)
        ->where('event', 'pivot_attached')
        ->first();

    expect($audit)->not->toBeNull()
        ->and($audit->changes['related'])->toBe(AuditPivotTag::class)
        ->and($audit->changes['ids'])->toContain($tag->id)
        ->and($parent->tags()->pluck('audit_pivot_tags.id'))->toContain($tag->id);
});

test('auditedDetach() and auditedSync() also appear in the parent\'s history', function (): void {
    $parent = AuditPivotParent::query()->create(['name' => 'Parent']);
    $tagA = AuditPivotTag::query()->create(['name' => 'A']);
    $tagB = AuditPivotTag::query()->create(['name' => 'B']);

    $parent->auditedAttach($parent->tags(), $tagA->id);
    $parent->auditedDetach($parent->tags(), $tagA->id);
    $parent->auditedSync($parent->tags(), [$tagB->id]);

    $events = Audit::query()
        ->where('subject_type', AuditPivotParent::class)
        ->where('subject_id', $parent->id)
        ->pluck('event');

    expect($events)->toContain('pivot_attached')
        ->and($events)->toContain('pivot_detached')
        ->and($events)->toContain('pivot_synced');
});
