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
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search name, email, phone…" class="min-h-11 rounded-lg border border-gray-300 px-3 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900 md:col-span-2">
        <select name="team" class="min-h-11 rounded-lg border border-gray-300 px-3 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900">
            <option value="">All teams</option>
            @foreach ($teams as $team)
                <option value="{{ $team->id }}" @selected(request('team') == $team->id)>{{ $team->name }}</option>
            @endforeach
        </select>
        <select name="status" class="min-h-11 rounded-lg border border-gray-300 px-3 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>
        <select name="role" class="min-h-11 rounded-lg border border-gray-300 px-3 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900">
            <option value="">All roles</option>
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" @selected(request('role') === $role->value)>{{ $role->label() }}</option>
            @endforeach
        </select>
        <div class="flex gap-2 md:col-span-4">
            <select name="sort" class="min-h-11 rounded-lg border border-gray-300 px-3 text-base focus:border-gray-900 focus:outline-none focus:ring-1 focus:ring-gray-900">
                <option value="name" @selected(request('sort', 'name') === 'name')>Sort by name</option>
                <option value="hire_date" @selected(request('sort') === 'hire_date')>Sort by hire date</option>
            </select>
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
