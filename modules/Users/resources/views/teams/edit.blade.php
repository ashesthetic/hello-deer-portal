<x-layouts.app :title="'Edit '.$team->name">
    <x-page-header :title="'Edit '.$team->name" />

    <x-card>
        <form method="POST" action="{{ route('users.teams.update', $team) }}" class="space-y-4">
            @csrf
            @method('PUT')

            @include('users::teams.partials.form')

            <x-form.actions cancel-href="{{ route('users.teams.index') }}" />
        </form>
    </x-card>
</x-layouts.app>
