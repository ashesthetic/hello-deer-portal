<x-layouts.app title="Add Fuel Volume Entry">
    <x-page-header title="Add Fuel Volume Entry" subtitle="Daily tank-gauge reading" />

    @include('fuel-volume::entries.partials._form', ['fuelVolumeEntry' => null, 'previousByGrade' => $previousByGrade])
</x-layouts.app>
