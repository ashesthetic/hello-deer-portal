{{--
    The read-only counterpart to edit.blade.php's grid — same frozen-
    column/sticky-header/totals-row/column shape (see
    .claude/rules/tables.md), rendered here in plain Blade loops since
    nothing on this page is interactive; no Alpine, no hidden-input
    serialization.
--}}
<x-layouts.app :title="'Schedule — '.$week->label()">
    <x-page-header :title="$week->label()">
        <x-slot:actions>
            @can('update', $schedule)
                <x-button href="{{ route('employee.schedules.edit', $schedule) }}" variant="secondary">Edit</x-button>
            @endcan
            <x-button href="{{ route('employee.schedules.index') }}" variant="secondary">Back to list</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset {{ $schedule->status->badge() }}">
            {{ $schedule->status->label() }}
        </span>
        <x-deleted-badge :record="$schedule" />
        @if ($schedule->status === \Modules\Employee\Enums\ScheduleStatus::Published && $schedule->published_at)
            <span class="text-sm text-gray-500">Published <x-datetime :value="$schedule->published_at" format="dateTimeMedium" /> by {{ $schedule->publisher->name }}</span>
        @endif
    </div>

    @if ($schedule->notes)
        <x-card class="mb-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Notes</p>
            <p class="mt-1 whitespace-pre-line text-sm text-gray-900">{{ $schedule->notes }}</p>
        </x-card>
    @endif

    {{--
        Work Hours owns everything checkbox/push-related below — this
        page only decides *whether* to show it (can('manage-work-hours')
        + published) and forwards its own already-built $days/$rows data
        as plain scalars/Carbon values. See .claude/rules/cross-module.md.
    --}}
    @php
        $canPushWorkHours = $schedule->status === \Modules\Employee\Enums\ScheduleStatus::Published
            && (auth()->user()?->can('manage-work-hours') ?? false);
    @endphp

    {{-- The one scrolling region — the page itself never scrolls sideways. --}}
    <x-work-hours::push-toolbar
        :schedule-id="$schedule->id"
        :active="$canPushWorkHours"
        :can-override="auth()->user()?->can('override-work-hours') ?? false"
    >
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr>
                        <th class="sticky left-0 top-0 z-20 w-40 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Employee</th>
                        @foreach ($days as $day)
                            <th class="sticky top-0 z-10 w-32 min-w-[8rem] border-b border-gray-200 px-3 py-2 text-left font-semibold text-gray-900 {{ $day['isToday'] ? 'bg-blue-50' : 'bg-white' }}">
                                {{ $day['label'] }}
                                <span class="block text-xs font-normal text-gray-500">{{ $day['date']->dateShort() }}</span>
                                @if ($canPushWorkHours)
                                    <x-work-hours::day-checkbox :date="$day['date']" />
                                @endif
                            </th>
                        @endforeach
                        <th class="sticky top-0 z-10 w-24 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="sticky left-0 z-10 w-40 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 align-top">
                                {{ $row['name'] }}
                                @if ($row['inactive'])
                                    <span class="ml-1 inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/20">Inactive</span>
                                @endif
                                @if ($canPushWorkHours)
                                    <x-work-hours::employee-checkbox :user-id="$row['user_id']" />
                                @endif
                            </td>
                            @foreach ($days as $day)
                                @php $dateKey = $day['date']->toDateString(); @endphp
                                <td class="w-32 min-w-[8rem] border-b border-gray-100 px-2 py-2 align-top {{ $day['isToday'] ? 'bg-blue-50/50' : '' }}">
                                    @forelse ($row['shiftsByDate'][$dateKey] as $shift)
                                        <div class="mb-1 rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-800">
                                            {{ $shift->formatRange() }}
                                            @if ($shift->crossesMidnight())
                                                <span class="ml-0.5 font-semibold text-gray-500" title="Ends the next day">+1</span>
                                            @endif
                                        </div>
                                    @empty
                                    @endforelse
                                    @if ($canPushWorkHours)
                                        <x-work-hours::cell-checkbox :user-id="$row['user_id']" :date="$day['date']" :has-shift="! empty($row['shiftsByDate'][$dateKey])" />
                                    @endif
                                </td>
                            @endforeach
                            <td class="w-24 min-w-[6rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ \Modules\Core\Support\AppDate::duration($row['totalMinutes']) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-3 py-6 text-center text-sm text-gray-500" colspan="{{ count($days) + 2 }}">No shifts on this schedule.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td class="sticky left-0 bottom-0 z-10 border-t border-r border-gray-200 bg-white px-3 py-2 font-semibold text-gray-900">Total</td>
                        @foreach ($days as $day)
                            @php $dateKey = $day['date']->toDateString(); @endphp
                            <td class="border-t border-gray-200 px-3 py-2 text-gray-700">{{ \Modules\Core\Support\AppDate::duration($dayTotalMinutes[$dateKey]) }}</td>
                        @endforeach
                        <td class="border-t border-gray-200 px-3 py-2 text-right font-semibold text-gray-900">{{ \Modules\Core\Support\AppDate::duration($grandTotalMinutes) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-work-hours::push-toolbar>

    <x-form.section title="Audit History" :collapsible="false" class="mt-4">
        <x-audit-history :subject="$schedule" :with-correlated="true" />
    </x-form.section>
</x-layouts.app>
