{{--
    Shared by create.blade.php and edit.blade.php. $workHour is null on
    create. worked_minutes is a plain x-form.input for now, not
    x-duration-field — Phase 4 adds that component
    (.claude/rules/forms.md); this field already accepts "8.5" or
    "8:30" today regardless, since
    ValidatesWorkHourFields::resolveWorkedMinutes() parses either before
    validation ever runs, independent of which component collected the
    raw text. $readOnly (edit only, default false) disables every field
    — a locked entry (past the lock window) is still fully visible, just
    not editable, per WorkHourPolicy's lock-window rule.
--}}
@props(['workHour' => null, 'employees', 'readOnly' => false])
<form method="POST" action="{{ $workHour ? route('work-hours.update', $workHour) : route('work-hours.store') }}" class="space-y-4">
    @csrf
    @if ($workHour)
        @method('PUT')
    @endif

    @if ($readOnly)
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            This entry is locked for your role — it's past the {{ config('work-hours.lock_after_days') }}-day edit window. An admin can still edit it.
        </div>
    @endif

    <x-form.section title="Work Hours" :collapsible="false">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.select
                name="user_id"
                label="Employee"
                :options="$employees->pluck('name', 'id')->all()"
                placeholder="Choose an employee"
                required
                :disabled="$readOnly"
                :value="$workHour?->user_id"
            />
            <x-form.date
                name="work_date"
                label="Date"
                required
                :disabled="$readOnly"
                :value="\Modules\Core\Support\AppDate::forDateInput($workHour?->work_date)"
            />
            <x-form.input
                name="worked_minutes"
                label="Hours worked"
                inputmode="decimal"
                placeholder="8.5 or 8:30"
                help="Enter as decimal hours (8.5) or h:mm (8:30)."
                required
                :disabled="$readOnly"
                :value="$workHour?->worked_minutes->formatDecimal()"
            />
            @if ($workHour?->scheduled_minutes)
                <div>
                    <div class="mb-1 block text-sm font-medium text-gray-700">Scheduled</div>
                    <div class="min-h-11 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-base text-gray-600">{{ $workHour->scheduled_minutes->format() }}</div>
                </div>
            @endif
        </div>

        @if ($workHour?->isAdjusted())
            <p class="mt-4 text-sm text-amber-700">
                Hand-adjusted by {{ $workHour->adjuster?->name ?? 'someone' }} on <x-datetime :value="$workHour->adjusted_at" />.
            </p>
        @endif

        <div class="mt-4">
            <x-form.textarea name="notes" label="Notes" :disabled="$readOnly" :value="$workHour?->notes" />
        </div>
    </x-form.section>

    @unless ($readOnly)
        <x-form.actions cancel-href="{{ route('work-hours.index') }}" />
    @endunless
</form>
