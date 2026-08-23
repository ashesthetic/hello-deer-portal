<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Exceptions\AuditImmutableException;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Demo\Models\DemoItem;

beforeEach(function (): void {
    $this->actingAs(User::factory()->create(['store_id' => Store::factory()->create()->id]));
});

test('writing an audit row produces no audit row — the self-audit guard holds', function (): void {
    $item = DemoItem::factory()->create();
    $countAfterCreate = Audit::query()->count();

    // Audit::write() is exactly what the global listener calls on every
    // model event — calling it directly here proves the listener's own
    // `$model instanceof Audit` guard (defense in depth on top of
    // Audit's #[NotAudited] attribute) actually holds, not just that the
    // attribute is present.
    Audit::write([
        'subject_type' => DemoItem::class,
        'subject_id' => $item->id,
        'subject_label' => 'Manual write',
        'tier' => AuditTier::Operational,
        'event' => 'created',
        'changes' => null,
    ]);

    expect(Audit::query()->count())->toBe($countAfterCreate + 1);
});

test('hard-deleting an audit row throws', function (): void {
    $item = DemoItem::factory()->create();
    $audit = Audit::query()->where('subject_type', DemoItem::class)->where('subject_id', $item->id)->firstOrFail();

    $audit->delete();
})->throws(AuditImmutableException::class);

test('updating an audit row throws', function (): void {
    $item = DemoItem::factory()->create();
    $audit = Audit::query()->where('subject_type', DemoItem::class)->where('subject_id', $item->id)->firstOrFail();

    $audit->event = 'tampered';
    $audit->save();
})->throws(AuditImmutableException::class);

test('Audit::disableFor() suppresses writes for its duration and restores state afterward', function (): void {
    $countBefore = Audit::query()->count();

    Audit::disableFor(function (): void {
        DemoItem::factory()->create();
    });

    expect(Audit::query()->count())->toBe($countBefore);

    // Auditing resumes after disableFor() returns.
    DemoItem::factory()->create();

    expect(Audit::query()->count())->toBe($countBefore + 1);
});
