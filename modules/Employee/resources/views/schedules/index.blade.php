@php
    // Plain PHP variables, not inline inside <x-table>'s own :rows="..."
    // attribute — same reasoning as FuelVolume's own index.blade.php.
    // 'week' and 'status' are pre-rendered HTML (badges), marked 'raw'
    // — <x-table> only supports data_get()+optional raw-HTML per
    // column, it has no per-cell slot override, so the badge markup is
    // built here rather than inline in the column definition.
    $tableColumns = [
        ['key' => 'week', 'label' => 'Week', 'raw' => true],
        ['key' => 'status', 'label' => 'Status', 'raw' => true],
        ['key' => 'shifts_count', 'label' => 'Shifts'],
    ];

    $statusBadge = fn (\Modules\Employee\Enums\ScheduleStatus $status): string => '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$status->badge().'">'.e($status->label()).'</span>';

    $tableRows = $schedules->getCollection()->map(function ($schedule) use ($currentWeek, $statusBadge): array {
        $week = \Modules\Core\ValueObjects\ScheduleWeek::for($schedule->week_start_date);
        $weekHtml = e($week->label());

        if ($week->equals($currentWeek)) {
            $weekHtml .= ' <span class="ml-1 inline-flex items-center rounded-full bg-gray-900 px-2 py-0.5 text-xs font-medium text-white">This week</span>';
        }

        return [
            'week' => $weekHtml,
            'status' => $statusBadge($schedule->status),
            'shifts_count' => $schedule->shifts_count,
            'model' => $schedule,
        ];
    });
@endphp
<x-layouts.app title="Schedules">
    <x-page-header title="Schedules">
        @can('create', \Modules\Employee\Models\Schedule::class)
            <x-slot:actions>
                <x-button href="{{ route('employee.schedules.create') }}">New schedule</x-button>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <x-deleted-records-banner />

    {{--
        The "this week" pin — always visible regardless of which page or
        status filter the table below is on, so a manager opening this
        screen never has to hunt through a sorted/filtered list to find
        the week that actually matters right now.
    --}}
    <x-card class="mb-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">This week</p>
                <p class="text-sm font-medium text-gray-900">{{ $currentWeek->label() }}</p>
            </div>

            @if ($currentWeekSchedule)
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $currentWeekSchedule->status->badge() }}">
                        {{ $currentWeekSchedule->status->label() }}
                    </span>
                    <x-button href="{{ route('employee.schedules.show', $currentWeekSchedule) }}" variant="secondary">View</x-button>
                </div>
            @elseif (\Illuminate\Support\Facades\Gate::allows('create', \Modules\Employee\Models\Schedule::class))
                <x-button href="{{ route('employee.schedules.create') }}" variant="secondary">Create this week's schedule</x-button>
            @else
                <p class="text-sm text-gray-500">No schedule yet.</p>
            @endif
        </div>
    </x-card>

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-3">
        <x-form.select
            name="status"
            label="Status"
            placeholder="All"
            :value="$statusFilter?->value"
            :options="collect($statusOptions)->mapWithKeys(fn ($case) => [$case->value => $case->label()])->all()"
        />
        <div class="flex items-end gap-2">
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('employee.schedules.index') }}" variant="secondary">Reset</x-button>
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
        :actions="fn ($row) => view('employee::schedules.partials.row-actions', ['schedule' => $row['model']])->render()"
        empty="No schedules yet."
    />

    <div class="mt-4">
        {{ $schedules->links() }}
    </div>
</x-layouts.app>
