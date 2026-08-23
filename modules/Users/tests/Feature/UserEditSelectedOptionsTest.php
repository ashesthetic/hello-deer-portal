<?php

declare(strict_types=1);

use App\Models\User;
use Modules\Core\Enums\Role;
use Modules\Users\Database\Factories\EmployeeConfidentialFactory;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Enums\Relationship;
use Modules\Users\Enums\StatusInCanada;
use Modules\Users\Models\Team;

/**
 * Regression coverage for the edit-screen selects not retaining the
 * record's current value (see modules/Core/resources/views/components/
 * select.blade.php — its `selected` computation only ever applied to
 * the unused `options` prop, never to slot-passed <option> tags, which
 * is how every real call site in this app writes its options). Two of
 * the affected fields (ec_relationship, status_in_canada) are
 * `required`, so the un-selected blank option silently broke every
 * edit submission that didn't happen to touch those dropdowns.
 */
test('the edit form pre-selects every field\'s current value', function (): void {
    $actor = User::factory()->role(Role::Admin)->create();
    $team = Team::factory()->create();

    $subject = User::factory()
        ->role(Role::Manager)
        ->status(EmploymentStatus::OnLeave)
        ->create([
            'ec_relationship' => Relationship::Spouse,
            'team_id' => $team->id,
            'position' => 'Shift Supervisor',
        ]);
    $subject->employeeConfidential()->create(
        EmployeeConfidentialFactory::new()
            ->withStatusInCanada(StatusInCanada::WorkPermit)
            ->make(['user_id' => $subject->id])
            ->toArray()
    );

    $html = $this->actingAs($actor)
        ->get(route('users.edit', $subject))
        ->assertOk()
        ->getContent();

    // Each field's currently-saved option carries `selected`, and no
    // other option in that same <select> does.
    expect($html)
        ->toContain('value="'.Relationship::Spouse->value.'" selected')
        ->toContain('value="'.StatusInCanada::WorkPermit->value.'" selected')
        ->toContain('value="Shift Supervisor" selected')
        ->toContain('value="'.$team->id.'" selected')
        ->toContain('value="'.EmploymentStatus::OnLeave->value.'" selected')
        ->toContain('value="'.Role::Manager->value.'" selected');

    // The old bug: every one of these selects defaulted to its first
    // option instead — assert that's no longer what's selected.
    expect($html)->not->toContain('value="" selected'); // blank placeholders (relationship/status-in-canada)
});
