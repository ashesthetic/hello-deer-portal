<x-layouts.app title="Add team">
    <x-page-header title="Add team" />

    <x-card>
        <form method="POST" action="{{ route('users.teams.store') }}" class="space-y-4">
            @csrf

            @include('users::teams.partials.form')

            <x-form.actions cancel-href="{{ route('users.teams.index') }}" />
        </form>
    </x-card>
</x-layouts.app>
