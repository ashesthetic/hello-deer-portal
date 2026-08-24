<x-layouts.app title="Users">
    <x-page-header title="Users">
        <x-slot:actions>
            @can('manage-users')
                <x-button href="{{ route('users.create') }}">Add user</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-deleted-records-banner />

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-4">
        <div class="md:col-span-2">
            <x-form.input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone…" />
        </div>
        <x-form.select name="team" :options="$teams->pluck('name', 'id')" placeholder="All teams" :value="request('team')" />
        <x-form.select name="status" :options="collect($statuses)->mapWithKeys(fn ($status) => [$status->value => $status->label()])" placeholder="All statuses" :value="request('status')" />
        <x-form.select name="role" :options="collect($roles)->mapWithKeys(fn ($role) => [$role->value => $role->label()])" placeholder="All roles" :value="request('role')" />
        <div class="flex gap-2 md:col-span-4">
            <x-form.select name="sort" :options="['name' => 'Sort by name', 'hire_date' => 'Sort by hire date']" :value="request('sort', 'name')" />
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('users.index') }}" variant="secondary">Reset</x-button>
        </div>
    </form>

    <x-table
        :columns="[
            ['key' => 'avatar', 'label' => '', 'raw' => true],
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'position', 'label' => 'Position'],
            ['key' => 'team', 'label' => 'Team'],
            ['key' => 'status', 'label' => 'Status', 'raw' => true],
            ['key' => 'role', 'label' => 'Role', 'raw' => true],
        ]"
        :rows="$users->getCollection()->map(fn ($user) => [
            'avatar' => view('core::components.avatar', ['src' => $user->photo_path ? route('users.photo', $user) : null, 'name' => $user->displayName(), 'size' => 'sm'])->render(),
            'name' => $user->displayName().($user->trashed() ? ' (deleted)' : ''),
            'position' => $user->position,
            'team' => $user->team?->name ?? '—',
            'status' => view('core::components.status-badge', ['status' => $user->status])->render(),
            'role' => view('core::components.role-badge', ['role' => $user->role])->render(),
            'model' => $user,
        ])"
        :actions="fn ($row) => view('users::partials.row-actions', ['subject' => $row['model']])->render()"
        empty="No users found."
    />

    <div class="mt-4">
        {{ $users->links() }}
    </div>
</x-layouts.app>
