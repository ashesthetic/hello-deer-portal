<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Modules\Core\Enums\Role;
use Modules\Core\Models\Store;
use Modules\Entry\Models\Department;
use Modules\Entry\Models\Section;

beforeEach(function (): void {
    $this->store = Store::factory()->create();
    $this->admin = User::factory()->role(Role::Admin)->create(['store_id' => $this->store->id]);
});

test('a section with three departments saves and reloads correctly', function (): void {
    Department::factory()->createRaw(['department_number' => '100001', 'description' => 'Dairy']);
    Department::factory()->createRaw(['department_number' => '100002', 'description' => 'Meat']);
    Department::factory()->createRaw(['department_number' => '100003', 'description' => 'Produce']);

    $response = $this->actingAs($this->admin)->post(route('entry.sections.store'), [
        'name' => 'Cold Cases',
        'description' => 'Refrigerated aisles',
        'is_active' => '1',
        'profit_percentage' => '-5.25',
        'department_ids' => ['100001', '100002', '100003'],
    ]);

    $section = Section::query()->where('name', 'Cold Cases')->firstOrFail();
    $response->assertRedirect(route('entry.sections.index'));

    expect($section->fresh()->departments()->count())->toBe(3)
        ->and($section->fresh()->departments->pluck('department_number')->sort()->values()->all())
        ->toBe(['100001', '100002', '100003'])
        ->and($section->fresh()->profit_percentage_basis_points->toPercentString())->toBe('-5.25');
});

test('a pivot row referencing a nonexistent department renders the fallback label and does not error', function (): void {
    $section = Section::factory()->for($this->store)->create();
    $section->syncDepartments(['999999']);

    $response = $this->actingAs($this->admin)->get(route('entry.sections.edit', $section));

    $response->assertOk()->assertSee('Unknown department (#999999)');
});

test('soft-deleting and restoring a section preserves its departments', function (): void {
    $department = Department::factory()->createRaw(['department_number' => '200001']);
    $section = Section::factory()->for($this->store)->create();
    $section->syncDepartments([$department->department_number]);

    $this->actingAs($this->admin)->delete(route('entry.sections.destroy', $section), ['reason' => 'no longer needed']);

    expect($section->fresh()->trashed())->toBeTrue()
        ->and(DB::table('section_department')->where('section_id', $section->id)->count())->toBe(1);

    $this->actingAs($this->admin)->post(route('entry.sections.restore', $section));

    expect($section->fresh()->trashed())->toBeFalse()
        ->and($section->fresh()->departments()->count())->toBe(1);
});

test('attaching a department appears in the section audit history', function (): void {
    $department = Department::factory()->createRaw(['department_number' => '300001']);
    $section = Section::factory()->for($this->store)->create();

    $section->syncDepartments([$department->department_number]);

    $audit = $section->audits()->where('event', 'pivot_synced')->latest('id')->first();

    expect($audit)->not->toBeNull()
        ->and($audit->changes['ids'])->toBe([$department->department_number]);
});

test('the multiselect renders selected values on edit and repopulates on validation failure', function (): void {
    $original = Department::factory()->createRaw(['department_number' => '400001', 'description' => 'Bakery']);
    $replacement = Department::factory()->createRaw(['department_number' => '400002', 'description' => 'Deli']);
    $section = Section::factory()->for($this->store)->create();
    $section->syncDepartments([$original->department_number]);

    // Edit, unmodified: the DB-persisted selection (400001) is what
    // seeds the multiselect's initial Alpine state — the only
    // server-rendered evidence of "selected," since chips themselves
    // render client-side via x-for. @js() escapes quotes as "
    // rather than emitting them literally, so assert on the bare id.
    $this->actingAs($this->admin)
        ->get(route('entry.sections.edit', $section))
        ->assertOk()
        ->assertSee('400001', false);

    // A failed submission (blank name) that swaps the selection to
    // 400002 — old() must feed 400002 back into the multiselect on the
    // next render, overriding the still-unchanged DB value of 400001.
    $this->actingAs($this->admin)->put(route('entry.sections.update', $section), [
        'name' => '',
        'is_active' => '1',
        'profit_percentage' => '0.00',
        'department_ids' => [$replacement->department_number],
    ])->assertSessionHasErrors('name');

    $response = $this->actingAs($this->admin)->get(route('entry.sections.edit', $section));
    $response->assertOk()->assertSee('400002', false);

    // The point of this test: 400002 (the failed submission) is what's
    // pre-selected now, not 400001 (the untouched DB value) — proving
    // old() actually overrode the controller's DB-derived default
    // rather than the id merely appearing somewhere else on the page
    // (e.g. among the raw <option> list, which always lists every
    // department regardless of selection state).
    preg_match_all('/JSON\.parse\(\'(.*?)\'\)/', $response->getContent(), $matches);
    $selectedJson = $matches[1][1] ?? ''; // the second JSON.parse(...) call is the selected-values array, not the options list
    expect($selectedJson)
        ->toContain('400002')
        ->not->toContain('400001');

    // The DB itself is untouched by the failed submission.
    expect($section->fresh()->departments->pluck('department_number')->all())->toBe([$original->department_number]);
});

test('profit_percentage is required and must be numeric', function (): void {
    $this->actingAs($this->admin)->post(route('entry.sections.store'), [
        'name' => 'No Percentage',
        'is_active' => '1',
    ])->assertSessionHasErrors('profit_percentage');

    $this->actingAs($this->admin)->post(route('entry.sections.store'), [
        'name' => 'Bad Percentage',
        'is_active' => '1',
        'profit_percentage' => 'not-a-number',
    ])->assertSessionHasErrors('profit_percentage');
});

test('the departments multiselect renders select-all and deselect-all controls', function (): void {
    Department::factory()->createRaw(['department_number' => '600001', 'description' => 'Bakery']);
    $section = Section::factory()->for($this->store)->create();

    $response = $this->actingAs($this->admin)->get(route('entry.sections.edit', $section));

    $response->assertOk()->assertSee('Select all')->assertSee('Deselect all');
});
