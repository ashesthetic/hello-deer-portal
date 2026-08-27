<x-layouts.app title="Add Work Hours">
    <x-page-header title="Add Work Hours" subtitle="A hand-entered day of worked hours" />

    @include('work-hours::partials._form', ['workHour' => null, 'employees' => $employees])
</x-layouts.app>
