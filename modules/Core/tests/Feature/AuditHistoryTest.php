<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;

final class AuditHistoryTestLineItem extends EloquentModel
{
    protected $table = 'audit_history_test_line_items';

    protected $fillable = ['name'];
}

beforeEach(function (): void {
    Schema::create('audit_history_test_line_items', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
    });

    $this->store = Store::factory()->create();
    $this->manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);
});

afterEach(function (): void {
    Schema::dropIfExists('audit_history_test_line_items');
});

test('fourteen child changes made in one request share one correlation ID', function (): void {
    // Simulates a Daily Data entry submission: one form, many rows —
    // the header-plus-line-items shape the correlation ID exists for.
    Route::middleware(['web', 'auth'])->post('/__test/create-fourteen-line-items', function () {
        for ($i = 1; $i <= 14; $i++) {
            AuditHistoryTestLineItem::query()->create(['name' => "Item {$i}"]);
        }

        return response()->noContent();
    });

    $this->actingAs($this->manager)
        ->post('/__test/create-fourteen-line-items')
        ->assertNoContent();

    $audits = Audit::query()->where('subject_type', AuditHistoryTestLineItem::class)->get();

    expect($audits)->toHaveCount(14)
        ->and($audits->pluck('correlation_id')->unique())->toHaveCount(1);
});

test('the history endpoint groups multiple audit rows for one subject under their shared correlation ID', function (): void {
    Route::middleware(['web', 'auth'])->post('/__test/update-widget-twice/{widget}', function (AuditHistoryTestLineItem $widget) {
        $widget->update(['name' => 'First edit']);
        $widget->update(['name' => 'Second edit']);

        return response()->noContent();
    });

    // Created outside the HTTP request below, so it lands in its own
    // correlation group — proving the two updates (made together, in
    // one request) group separately from it, not everything into one.
    $widget = AuditHistoryTestLineItem::query()->create(['name' => 'Original']);

    $this->actingAs($this->manager)
        ->post("/__test/update-widget-twice/{$widget->id}")
        ->assertNoContent();

    $response = $this->actingAs($this->manager)->getJson('/audit-log/history?'.http_build_query([
        'subject_type' => AuditHistoryTestLineItem::class,
        'subject_id' => $widget->id,
    ]));

    $response->assertOk();

    $groups = collect($response->json('groups'));
    $updateGroup = $groups->first(fn (array $group): bool => count($group['entries']) === 2);

    expect($groups)->toHaveCount(2) // one "created" group, one "updated x2" group
        ->and($updateGroup)->not->toBeNull()
        ->and(collect($updateGroup['entries'])->pluck('column'))->each->toBe('name');
});
