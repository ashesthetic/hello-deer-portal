{{--
    Renders the selectable weeks from Modules\Core\ValueObjects\
    ScheduleWeek::selectableWindow() as a radio-card list — each week's
    date range, and disabled with an "Already exists" note when
    $existingWeeks already has an active schedule for it (a plain
    radio's own `disabled` attribute, not merely styled to look
    unavailable — it can't be submitted).

    $weeks: list<ScheduleWeek>. $existingWeeks: list<string> of
    'Y-m-d' week_start_date values already scheduled.

    autoSubmit: picking a week submits its enclosing <form> immediately
    — this is the whole field, so "pick" and "confirm" are the same
    action rather than a separate Save click on top. A JS-only
    convenience, not a replacement for a real submit button: the
    enclosing form's own submit button (Schedule::create's page still
    renders <x-form.actions>) keeps working exactly as before if JS is
    off, so nothing regresses, it's just redundant once a week is
    picked.
--}}
@props([
    'label' => null,
    'name',
    'weeks' => [],
    'existingWeeks' => [],
    'value' => null,
    'required' => false,
    'help' => null,
    'autoSubmit' => false,
])
@php
    $selectedValue = old($name, $value);
@endphp
<x-form.partials.field-wrapper :name="$name" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <div class="space-y-2" role="radiogroup" @if ($label) aria-label="{{ $label }}" @endif>
        @foreach ($weeks as $week)
            @php
                $dateKey = $week->startDate->toDateString();
                $exists = in_array($dateKey, $existingWeeks, true);
            @endphp
            <label
                class="flex min-h-11 items-center justify-between gap-3 rounded-lg border px-3 py-2.5 text-base has-[:checked]:border-gray-900 has-[:checked]:ring-1 has-[:checked]:ring-gray-900
                    {{ $exists ? 'cursor-not-allowed border-gray-200 bg-gray-50 text-gray-400' : 'cursor-pointer border-gray-300 text-gray-900 hover:border-gray-400' }}"
            >
                <span class="flex items-center gap-2.5">
                    <input
                        type="radio"
                        name="{{ $name }}"
                        value="{{ $dateKey }}"
                        @checked((string) $selectedValue === $dateKey)
                        @disabled($exists)
                        {{-- @change, not @click — keyboard arrow-key
                             selection within a radio group fires only a
                             change event, never a click, so @click
                             would silently skip keyboard users here. --}}
                        @if ($autoSubmit) x-data @change="$el.closest('form').requestSubmit()" @endif
                        class="h-5 w-5 border-gray-300 text-gray-900 focus:ring-gray-900 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                    {{ $week->label() }}
                </span>
                @if ($exists)
                    <span class="text-xs font-medium text-gray-400">Already exists</span>
                @endif
            </label>
        @endforeach
    </div>
</x-form.partials.field-wrapper>
