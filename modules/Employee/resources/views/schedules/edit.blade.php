{{--
    The schedule editor — one table at every breakpoint, frozen employee
    column, sticky header row, horizontally-scrollable day columns. See
    .claude/rules/tables.md for the frozen-column pattern this is the
    reference implementation of.

    Every active employee is a row from the moment this page loads —
    there's no separate "add employee" step. Each day is a single
    Start/End <x-form.time-field> pair, real Blade-rendered form fields
    (not an Alpine-templated workaround — every row and cell is known at
    render time, since the employee list no longer depends on which
    shifts happen to already exist). Leave both blank for a day off.
--}}
<x-layouts.app :title="'Edit — '.$week->label()">
    <x-page-header :title="'Edit — '.$week->label()">
        <x-slot:actions>
            @can('publish', $schedule)
                @if ($schedule->status === \Modules\Employee\Enums\ScheduleStatus::Draft)
                    <form method="POST" action="{{ route('employee.schedules.publish', $schedule) }}">
                        @csrf
                        <x-button type="submit">Publish</x-button>
                    </form>
                    <p class="mt-1 text-xs text-gray-500">Publishing only affects shifts already saved — save first if you have pending changes.</p>
                @else
                    <form method="POST" action="{{ route('employee.schedules.unpublish', $schedule) }}">
                        @csrf
                        <x-button type="submit" variant="secondary">Unpublish</x-button>
                    </form>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    <p class="mb-4 text-sm text-gray-600">Set a start and end time for each employee and day. Leave both blank for a day off.</p>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 p-4">
            <p class="mb-2 text-sm font-semibold text-red-800">Fix these before saving:</p>
            <ul class="list-disc space-y-1 pl-5 text-sm text-red-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('warnings') && count(session('warnings')) > 0)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 p-4">
            <p class="mb-2 text-sm font-semibold text-amber-800">Worth double-checking (these don't block saving):</p>
            <ul class="list-disc space-y-1 pl-5 text-sm text-amber-700">
                @foreach (session('warnings') as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($priorWeeks !== [])
        <x-card class="mb-4">
            <details>
                <summary class="cursor-pointer text-sm font-medium text-gray-900">Copy from another week</summary>
                <div class="mt-3 space-y-2">
                    @foreach ($priorWeeks as $prior)
                        <form method="POST" action="{{ route('employee.schedules.copy-from', $schedule) }}" class="flex items-center justify-between gap-3">
                            @csrf
                            <input type="hidden" name="source_schedule_id" value="{{ $prior['id'] }}"> {{-- check-conventions-ignore: a hidden field carries no label/error/help chrome to gain from x-form.*, same reasoning CopyScheduleRequest's own single field needs no dedicated component --}}
                            <span class="text-sm text-gray-700">{{ $prior['label'] }} — {{ $prior['shifts_count'] }} shift(s). Employees no longer active are skipped and reported.</span>
                            <x-button type="submit" variant="secondary">Copy</x-button>
                        </form>
                    @endforeach
                </div>
            </details>
        </x-card>
    @endif

    <div x-data="scheduleGrid()" x-init="$nextTick(() => scrollToToday($refs.scrollContainer))">
        <form method="POST" action="{{ route('employee.schedules.update', $schedule) }}">
            @csrf
            @method('PUT')

            {{-- The one scrolling region — the page itself never scrolls sideways. --}}
            <div class="overflow-x-auto rounded-lg border border-gray-200" x-ref="scrollContainer" style="-webkit-overflow-scrolling: touch;">
                <table class="w-full border-collapse text-sm">
                    <thead>
                        <tr>
                            {{-- The corner cell: sticky both ways, highest z-index — the one most likely to render wrong. --}}
                            <th class="sticky left-0 top-0 z-20 w-48 min-w-[12rem] border-b border-r border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Employee</th>
                            @foreach ($days as $day)
                                <th
                                    class="sticky top-0 z-10 w-40 min-w-[10rem] border-b border-gray-200 px-3 py-2 text-left font-semibold uppercase text-gray-900 {{ $day['isToday'] ? 'bg-blue-50' : 'bg-white' }}"
                                    @if ($day['isToday']) data-today @endif
                                >
                                    {{ $day['label'] }}
                                    <span class="block text-xs font-normal normal-case text-gray-500">{{ $day['date']->dayMonth() }}</span>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            <tr>
                                <td class="sticky left-0 z-10 w-48 min-w-[12rem] border-b border-r border-gray-200 bg-white px-3 py-2 align-top">
                                    <span class="font-medium text-gray-900">{{ $row['name'] }}</span>
                                    <span class="text-gray-500">({{ number_format($row['totalMinutes'] / 60, 1) }}h)</span>
                                    @if ($row['inactive'])
                                        <span class="mt-1 block w-fit rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-600 ring-1 ring-inset ring-gray-500/20">Inactive</span>
                                    @endif
                                </td>
                                @foreach ($days as $day)
                                    @php $cell = $row['cells'][$day['date']->toDateString()]; @endphp
                                    <td class="w-40 min-w-[10rem] border-b border-gray-100 px-2 py-2 align-top {{ $day['isToday'] ? 'bg-blue-50/50' : '' }}">
                                        <input type="hidden" name="shifts[{{ $cell['key'] }}][id]" value="{{ $cell['id'] }}"> {{-- check-conventions-ignore: identity fields the server computes, not user input — no label/error chrome to gain from x-form.* --}}
                                        <input type="hidden" name="shifts[{{ $cell['key'] }}][user_id]" value="{{ $row['user_id'] }}"> {{-- check-conventions-ignore: same as [id] above --}}
                                        <input type="hidden" name="shifts[{{ $cell['key'] }}][shift_date]" value="{{ $day['date']->toDateString() }}"> {{-- check-conventions-ignore: same as [id] above --}}
                                        <x-form.time-field
                                            label="Start"
                                            :name="'shifts['.$cell['key'].'][starts_at]'"
                                            :id="'shift-'.$cell['key'].'-starts'"
                                            :value="$cell['starts_at']"
                                            :slot-starts="config('schedule.slot_starts_at')"
                                            :slot-ends="config('schedule.slot_ends_at')"
                                            :slot-interval="config('schedule.slot_interval')"
                                        />
                                        <div class="mt-1">
                                            <x-form.time-field
                                                label="End"
                                                :name="'shifts['.$cell['key'].'][ends_at]'"
                                                :id="'shift-'.$cell['key'].'-ends'"
                                                :value="$cell['ends_at']"
                                                :slot-starts="config('schedule.slot_starts_at')"
                                                :slot-ends="config('schedule.slot_ends_at')"
                                                :slot-interval="config('schedule.slot_interval')"
                                            />
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td class="px-3 py-6 text-center text-sm text-gray-500" colspan="{{ count($days) + 1 }}">No active employees to schedule.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-form.actions cancel-href="{{ route('employee.schedules.show', $schedule) }}" save-label="Save draft" />
        </form>
    </div>
</x-layouts.app>
