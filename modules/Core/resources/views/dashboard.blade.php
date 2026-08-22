<x-layouts.app title="Dashboard">
    <x-page-header title="Dashboard" subtitle="{{ 'Signed in as ' . auth()->user()->name }}" />

    <x-empty-state>
        Nothing here yet — this is a placeholder landing page. Modules add their own dashboard widgets later.
    </x-empty-state>
</x-layouts.app>
