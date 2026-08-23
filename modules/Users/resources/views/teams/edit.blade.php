<x-layouts.app :title="'Edit '.$team->name">
    <x-page-header :title="'Edit '.$team->name" />

    <x-card>
        <form method="POST" action="{{ route('users.teams.update', $team) }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('users::teams.partials.form')

            <div class="flex justify-end gap-3 pt-2">
                <x-button href="{{ route('users.teams.index') }}" variant="secondary">Cancel</x-button>
                <x-button type="submit">Save</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
