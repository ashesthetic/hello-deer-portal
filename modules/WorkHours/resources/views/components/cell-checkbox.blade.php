{{--
    One cell's selection checkbox, plus a pushed/adjusted marker dot —
    both live here together since both key off the same (user, date)
    lookup. No checkbox at all when there's no shift or the date is
    future (not a disabled one — .claude/rules/blade-ui.md's "hide,
    don't disable" carried into a selection control, and Phase 3's own
    "the eye is not drawn to something unusable"). data-wh-* attributes
    are what the day-header/employee-row select-all checkboxes query
    against client-side — see push-toolbar.js's toggleDay()/
    toggleEmployee().

    One WorkHour lookup per cell — a real N+1 on a page with many
    employees × 7 days, accepted for now (each is a single indexed
    (user_id, work_date) lookup); a future pass could have the caller
    pass a bulk-fetched map down instead.
--}}
@props(['userId', 'date', 'hasShift' => false])
@php
    $dateString = $date instanceof \Illuminate\Support\Carbon || $date instanceof \Carbon\CarbonImmutable ? $date->toDateString() : (string) $date;
    $isFuture = $dateString > \Modules\Core\Support\AppDate::today()->toDateString();
    $existing = \Modules\WorkHours\Models\WorkHour::query()
        ->where('user_id', $userId)
        ->where('work_date', $dateString)
        ->first(['id', 'adjusted_at']);
@endphp
<div class="flex items-center gap-1.5">
    @if ($hasShift && ! $isFuture)
        {{-- check-conventions-ignore: a client-side multi-select checkbox, state read via Alpine and posted as JSON — not a submitted <form> field, so x-form.checkbox's label/old()/hidden-false wiring doesn't apply. --}}
        <input
            type="checkbox"
            data-wh-cell
            data-wh-user="{{ $userId }}"
            data-wh-date="{{ $dateString }}"
            x-bind:checked="isSelected({{ $userId }}, '{{ $dateString }}')"
            @change="toggle({{ $userId }}, '{{ $dateString }}')"
            class="h-4 w-4 shrink-0 rounded border-gray-300 text-gray-900 focus:ring-gray-900"
            aria-label="Select {{ $dateString }} for work hours"
        >
    @endif
    @if ($existing)
        <span
            class="inline-block h-2 w-2 shrink-0 rounded-full {{ $existing->adjusted_at ? 'bg-amber-500' : 'bg-green-500' }}"
            title="{{ $existing->adjusted_at ? 'Hand-adjusted in Work Hours' : 'Pushed to Work Hours' }}"
        ></span>
    @endif
</div>
