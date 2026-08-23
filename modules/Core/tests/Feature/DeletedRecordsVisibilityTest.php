<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Enums\Role;
use Modules\Core\Http\Middleware\ResolveDeletedRecordsVisibility;
use Modules\Core\Models\Audit;
use Modules\Core\Models\Store;
use Modules\Core\Support\DeletedRecordsVisibility;

/**
 * A throwaway fixture + an ad hoc route — Core's own tests can't depend
 * on Demo. Modules\Core\Http\Middleware\ResolveDeletedRecordsVisibility
 * is registered per-module by ModuleServiceProvider::webMiddleware(),
 * right after 'auth' — not globally — so this ad hoc route (which
 * bypasses ModuleServiceProvider entirely) has to list it explicitly to
 * exercise the same behavior a real module route gets for free. See
 * .claude/rules/testing.md on hitting a literal URI rather than a
 * same-test route name.
 */
final class DeletedRecordsVisibilityTestWidget extends EloquentModel
{
    use SoftDeletes;

    protected $table = 'deleted_records_visibility_test_widgets';

    protected $fillable = ['name'];
}

beforeEach(function (): void {
    Schema::create('deleted_records_visibility_test_widgets', function ($table): void {
        $table->id();
        $table->string('name');
        $table->timestamps();
        $table->softDeletes();
        $table->unsignedBigInteger('deleted_by')->nullable();
    });

    Route::get('/__test/deleted-visibility', function () {
        return DeletedRecordsVisibilityTestWidget::query()
            ->withDeletedIfRequested()
            ->pluck('name')
            ->implode(',');
    })->middleware(['web', ResolveDeletedRecordsVisibility::class]);

    $this->store = Store::factory()->create();

    $active = DeletedRecordsVisibilityTestWidget::query()->create(['name' => 'Active']);
    $trashed = DeletedRecordsVisibilityTestWidget::query()->create(['name' => 'Trashed']);
    $trashed->delete();
});

afterEach(function (): void {
    Schema::dropIfExists('deleted_records_visibility_test_widgets');
});

test('a super_admin with ?with_deleted=1 sees trashed rows, and the activation is audited', function (): void {
    $superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);
    $auditCountBefore = Audit::query()->where('event', 'deleted_records_visibility_activated')->count();

    $response = $this->actingAs($superAdmin)->get('/__test/deleted-visibility?with_deleted=1');

    $response->assertOk()->assertSee('Active')->assertSee('Trashed');

    expect(Audit::query()->where('event', 'deleted_records_visibility_activated')->count())
        ->toBe($auditCountBefore + 1);
});

test('a manager with the same param sees exactly the same rows as without it, with no 403', function (): void {
    $manager = User::factory()->role(Role::Manager)->create(['store_id' => $this->store->id]);

    $withParam = $this->actingAs($manager)->get('/__test/deleted-visibility?with_deleted=1');
    $withoutParam = $this->actingAs($manager)->get('/__test/deleted-visibility');

    $withParam->assertOk()->assertSee('Active')->assertDontSee('Trashed');
    $withoutParam->assertOk()->assertSee('Active')->assertDontSee('Trashed');
});

test('the flag does not persist to a following request without the parameter', function (): void {
    $superAdmin = User::factory()->role(Role::SuperAdmin)->create(['store_id' => $this->store->id]);

    $this->actingAs($superAdmin)->get('/__test/deleted-visibility?with_deleted=1')
        ->assertSee('Trashed');

    // In real deployment (classic PHP-FPM, no Octane) every request
    // already gets a brand-new Application container from scratch — that
    // alone is what makes the flag "per-request, never sticky", not a
    // special binding type. Pest, unlike a real process boundary,
    // doesn't rebuild the container between two $this->get() calls
    // within one test method, so this line stands in for that boundary —
    // exactly what a fresh request's container would look like.
    $this->app->forgetInstance(DeletedRecordsVisibility::class);

    $this->actingAs($superAdmin)->get('/__test/deleted-visibility')
        ->assertDontSee('Trashed');
});
