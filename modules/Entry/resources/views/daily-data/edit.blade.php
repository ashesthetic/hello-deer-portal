<x-layouts.app title="Edit Daily Entry">
    <x-page-header title="Edit Daily Entry" :subtitle="$dailyEntry->business_date->dateMedium()" />

    @include('entry::daily-data.partials._form')
</x-layouts.app>
