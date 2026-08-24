<x-layouts.app title="New Daily Entry">
    <x-page-header title="New Daily Entry" subtitle="Daily till/shift entry" />

    @include('entry::daily-data.partials._form', ['dailyEntry' => null])
</x-layouts.app>
