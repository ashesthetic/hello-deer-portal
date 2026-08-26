<x-layouts.app title="New Schedule">
    <x-page-header title="New Schedule" />

    <form method="POST" action="{{ route('employee.schedules.store') }}" class="max-w-md space-y-4">
        @csrf

        <x-form.week-picker
            label="Week"
            name="week_start_date"
            :weeks="$weeks"
            :existing-weeks="$existingWeeks"
            required
            auto-submit
        />

        <x-form.actions cancel-href="{{ route('employee.schedules.index') }}" />
    </form>
</x-layouts.app>
