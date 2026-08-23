<x-layouts.app title="Add team">
    <x-page-header title="Add team" />

    <x-card>
        <form method="POST" action="{{ route('users.teams.store') }}" class="space-y-4">
            @csrf

            @include('users::teams.partials.form')

            <div class="flex justify-end gap-3 pt-2">
                <x-button href="{{ route('users.teams.index') }}" variant="secondary">Cancel</x-button>
                <x-button type="submit">Save</x-button>
            </div>
        </form>
    </x-card>
</x-layouts.app>
