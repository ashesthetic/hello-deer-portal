<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Modules\Core\Http\Controllers\Controller;
use Modules\Users\Http\Requests\StoreTeamRequest;
use Modules\Users\Http\Requests\UpdateTeamRequest;
use Modules\Users\Models\Team;

final class TeamController extends Controller
{
    public function index(): View
    {
        $this->authorize('viewAny', Team::class);

        return view('users::teams.index', [
            'teams' => Team::query()->withCount('users')->orderBy('name')->paginate(15),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Team::class);

        return view('users::teams.create');
    }

    public function store(StoreTeamRequest $request): RedirectResponse
    {
        $this->authorize('create', Team::class);

        Team::query()->create($request->validated());

        return redirect()->route('users.teams.index')->with('success', 'Team created.');
    }

    public function edit(Team $team): View
    {
        $this->authorize('update', $team);

        return view('users::teams.edit', ['team' => $team]);
    }

    public function update(UpdateTeamRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('update', $team);

        $team->update($request->validated());

        return redirect()->route('users.teams.index')->with('success', 'Team updated.');
    }

    /**
     * Deleting a team with assigned users: blocked, with the count shown
     * — not forced reassignment. See docs/adr/0006 for the reasoning
     * (an admin should choose where those employees land, not have the
     * system silently null out their team).
     */
    public function destroy(Team $team): RedirectResponse
    {
        $this->authorize('delete', $team);

        $userCount = $team->users()->count();

        if ($userCount > 0) {
            return redirect()->route('users.teams.index')
                ->with('error', "Can't delete \"{$team->name}\" — {$userCount} ".Str::plural('user', $userCount).' still assigned. Reassign them first.');
        }

        $team->delete();

        return redirect()->route('users.teams.index')->with('success', 'Team deleted.');
    }
}
