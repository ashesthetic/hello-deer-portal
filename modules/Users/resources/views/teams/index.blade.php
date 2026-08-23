<x-layouts.app title="Teams">
    <x-page-header title="Teams">
        <x-slot:actions>
            <x-button href="{{ route('users.teams.create') }}">Add team</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-table
        :columns="[
            ['key' => 'name', 'label' => 'Name'],
            ['key' => 'members', 'label' => 'Members'],
            ['key' => 'status', 'label' => 'Status'],
        ]"
        :rows="$teams->getCollection()->map(fn ($team) => [
            'name' => $team->name,
            'members' => $team->users_count,
            'status' => $team->is_active ? 'Active' : 'Inactive',
            'model' => $team,
        ])"
        :actions="fn ($row) => view('users::teams.partials.row-actions', ['team' => $row['model']])->render()"
        empty="No teams yet."
    />

    <div class="mt-4">
        {{ $teams->links() }}
    </div>
</x-layouts.app>
