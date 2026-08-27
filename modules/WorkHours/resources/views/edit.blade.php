<x-layouts.app :title="'Work Hours — '.$workHour->work_date->dateMedium()">
    <x-page-header :title="$workHour->work_date->dateMedium()" subtitle="Edit work hours">
        <x-slot:actions>
            <x-button href="{{ route('work-hours.show', $workHour) }}" variant="secondary">Back</x-button>
        </x-slot:actions>
    </x-page-header>

    @include('work-hours::partials._form', ['workHour' => $workHour, 'employees' => $employees, 'readOnly' => $readOnly])
</x-layouts.app>
