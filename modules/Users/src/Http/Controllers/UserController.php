<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Enums\Role;
use Modules\Core\Http\Controllers\Controller;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Http\Requests\DeleteUserRequest;
use Modules\Users\Http\Requests\StoreUserRequest;
use Modules\Users\Http\Requests\UpdateUserRequest;
use Modules\Users\Models\Team;
use Modules\Users\Services\UserService;

final class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    /**
     * Search by name/email/phone, filter by team/status/role, sort by
     * name/hire_date. withDeletedIfRequested() is the only place this
     * controller consults the visibility flag — an aggregate would never
     * call it, and would be unaffected by the flag as a result. See
     * .claude/rules/soft-deletes.md.
     */
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $query = User::query()->withDeletedIfRequested();

        if ($search = $request->string('search')->trim()->toString()) {
            $query->where(function ($q) use ($search): void {
                $q->where('full_legal_name', 'like', "%{$search}%")
                    ->orWhere('preferred_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', '%'.preg_replace('/\D+/', '', $search).'%');
            });
        }

        if ($teamId = $request->integer('team')) {
            $query->where('team_id', $teamId);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($role = $request->string('role')->toString()) {
            $query->where('role', $role);
        }

        $sort = $request->string('sort', 'name')->toString();
        $direction = $request->string('direction', 'asc')->toString() === 'desc' ? 'desc' : 'asc';

        match ($sort) {
            'hire_date' => $query->orderBy('hire_date', $direction),
            default => $query->orderBy('preferred_name', $direction)->orderBy('full_legal_name', $direction),
        };

        return view('users::index', [
            'users' => $query->paginate(15)->withQueryString(),
            'teams' => Team::query()->orderBy('name')->get(),
            'statuses' => EmploymentStatus::cases(),
            'roles' => Role::cases(),
        ]);
    }

    public function show(User $user): View
    {
        $this->authorize('view', $user);

        return view('users::show', [
            'subject' => $user,
            'confidential' => $user->can('view-sensitive-employee-data') ? $user->employeeConfidential : null,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('users::create', [
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $user = $this->users->create($request->validated());

        return redirect()->route('users.show', $user)->with('success', 'User created.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        return view('users::edit', [
            'subject' => $user,
            'confidential' => $user->employeeConfidential,
            'teams' => Team::query()->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $this->users->update($user, $request->validated());

        return redirect()->route('users.show', $user)->with('success', 'User updated.');
    }

    public function destroy(DeleteUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->users->delete($user, $request->validated('reason'));

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }
}
