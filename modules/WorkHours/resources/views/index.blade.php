@php
    // Plain PHP variables, not inline inside <x-table>'s own :rows="..."
    // attribute — same reasoning FuelVolume's own index.blade.php
    // documents for the identical pattern.
    $tableColumns = [
        ['key' => 'work_date', 'label' => 'Date'],
        ['key' => 'employee', 'label' => 'Employee'],
        ['key' => 'hours', 'label' => 'Hours'],
        ['key' => 'source', 'label' => 'Source'],
        ['key' => 'adjusted', 'label' => 'Adjusted'],
    ];

    $tableRows = $workHours->getCollection()->map(fn ($workHour): array => [
        'work_date' => $workHour->work_date->dateMedium(),
        'employee' => $workHour->user?->name ?? "User #{$workHour->user_id}",
        'hours' => $workHour->worked_minutes->formatDecimal(),
        'source' => $workHour->source->label(),
        'adjusted' => $workHour->isAdjusted() ? 'Yes' : 'No',
        'model' => $workHour,
    ]);
@endphp
<x-layouts.app title="Work Hours">
    <x-page-header title="Work Hours" subtitle="Hours worked per employee, per day">
        <x-slot:actions>
            @can('manage-work-hours')
                <x-button href="{{ route('work-hours.create') }}">Add entry</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-deleted-records-banner />

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-4">
        <x-form.select name="user_id" label="Employee" placeholder="All employees" :options="$employees->pluck('name', 'id')->all()" :value="request('user_id')" />
        <x-form.date name="from" label="From" :value="request('from')" />
        <x-form.date name="to" label="To" :value="request('to')" />
        <div class="flex items-end gap-2">
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('work-hours.index') }}" variant="secondary">Reset</x-button>
        </div>
        @can('view-deleted-records')
            <div class="flex items-end">
                <a href="{{ request()->fullUrlWithQuery(['with_deleted' => 1]) }}" class="text-sm text-gray-500 underline">Show deleted</a>
            </div>
        @endcan
    </form>

    <x-table
        :columns="$tableColumns"
        :rows="$tableRows"
        :actions="fn ($row) => view('work-hours::partials.row-actions', ['workHour' => $row['model']])->render()"
        empty="No work hours found."
    />

    <div class="mt-4">
        {{ $workHours->links() }}
    </div>
</x-layouts.app>
