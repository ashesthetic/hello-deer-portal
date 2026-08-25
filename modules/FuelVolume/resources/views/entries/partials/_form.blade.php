{{--
    Shared by create.blade.php and edit.blade.php. $fuelVolumeEntry is
    null on create. $dispensed (array<string, FuelVolumeDispensedResult>,
    keyed by FuelGrade::value) is only meaningful on edit — create passes
    an empty array. $previousByGrade (array<string, FuelVolumeEntryGrade|null>)
    is only meaningful on create — edit passes an empty array, reading
    the same "previous reading" out of $dispensed instead (both are
    ultimately FuelVolumeCalculator lookups, just two different methods
    for two different situations — see that service's own docblocks).
    $readOnly (edit only, default false) renders every field disabled
    inside a plain <fieldset> — a locked entry is still fully visible,
    just not editable, per FuelVolumeEntryPolicy's lock-window/reopen
    rules.

    One root Alpine scope (fuelVolumeEntryForm,
    modules/FuelVolume/resources/js/fuel-volume-entry-form.js) spans
    every grade panel so the Calculated section's dispensed figure can
    update live as TC Volume changes — see that file's own docblock for
    why addedVolumeLitres is deliberately frozen at page load rather than
    live-recomputed from the Added Fuel repeater.

    NOTE: Phase 3's own brief asks for "a link to the same day's Daily
    Data entry if one exists, read through the contract" here. Modules\
    Entry doesn't yet publish a DailyEntryReader-shaped contract (only
    DepartmentRepositoryContract exists, for pb_departments) — building
    one is Entry's own module boundary to open, not FuelVolume's to
    reach around (docs/adr/0001-module-boundaries.md: this module must
    not know Daily Data exists). Deliberately omitted rather than
    fabricated; see the conversation this phase's own review flagged it
    in.
--}}
@php
    $isEdit = $fuelVolumeEntry !== null;
    $readOnly = $readOnly ?? false;
    $dispensed ??= [];
    $previousByGrade ??= [];

    // Resolved once per grade, here, rather than re-derived inside both
    // the JS-config block below and the grade-panel loop further down —
    // $isEdit picks which of the two FuelVolumeCalculator lookups this
    // page actually has (see this file's own docblock).
    $previousReadingByGrade = [];

    foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade) {
        $previousReadingByGrade[$grade->value] = $isEdit
            ? ['volume' => $dispensed[$grade->value]->previousVolume, 'date' => $dispensed[$grade->value]->previousDate]
            : ['volume' => $previousByGrade[$grade->value]?->tc_volume_ml, 'date' => $previousByGrade[$grade->value]?->fuelVolumeEntry?->business_date];
    }

    $initialFields = [];
    $previousVolumeLitres = [];
    $addedVolumeLitres = [];

    foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade) {
        $gradeRow = $fuelVolumeEntry?->gradeRow($grade);
        $initialFields["grades[{$grade->value}][tc_volume_ml]"] = old("grades.{$grade->value}.tc_volume_ml", $gradeRow?->tc_volume_ml?->toLitres() ?? '0');

        $previousVolume = $previousReadingByGrade[$grade->value]['volume'];
        $previousVolumeLitres[$grade->value] = $previousVolume !== null ? (float) $previousVolume->toLitres() : null;
        $addedVolumeLitres[$grade->value] = $isEdit ? (float) $gradeRow->added_volume_ml->toLitres() : 0.0;
    }
@endphp
<div
    x-data="fuelVolumeEntryForm({
        initialFields: @js($initialFields),
        previousVolumeLitres: @js($previousVolumeLitres),
        addedVolumeLitres: @js($addedVolumeLitres),
    })"
    @input="onNativeInput($event)"
>
    @if ($readOnly)
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            This entry is locked for your role — either it's past the {{ config('fuel-volume.lock_after_days') }}-day
            edit window, or it's already marked Complete. Ask a manager or admin to make changes.
        </div>
    @endif

    <form method="POST" action="{{ $fuelVolumeEntry ? route('fuel-volume.entries.update', $fuelVolumeEntry) : route('fuel-volume.entries.store') }}" class="space-y-4">
        @csrf
        @if ($fuelVolumeEntry)
            @method('PUT')
        @endif

        @if (session('duplicate_fuel_volume_entry_id'))
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                An entry for this business date already exists —
                <a href="{{ route('fuel-volume.entries.edit', session('duplicate_fuel_volume_entry_id')) }}" class="font-medium underline">edit it instead</a>.
            </div>
        @endif

        <fieldset @if ($readOnly) disabled @endif class="space-y-4">
            {{-- 1. Date & Status --}}
            <x-form.section title="Date & Status" :collapsible="false">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-form.date label="Business Date" name="business_date" :value="old('business_date', \Modules\Core\Support\AppDate::forDateInput($fuelVolumeEntry?->business_date))" required />
                    <x-form.select label="Status" name="status" :options="['draft' => 'Draft', 'complete' => 'Complete']" :value="old('status', $fuelVolumeEntry?->status?->value ?? 'draft')" required />
                </div>
            </x-form.section>

            {{-- 2-4. Regular / Premium / Diesel — one subsection per
                 grade (Modules\FuelVolume\Enums\FuelGrade), rendered
                 from the shared _grade-fields partial so the three
                 can't drift apart. --}}
            @foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade)
                <x-form.section :title="$grade->label().' Fuel'" :collapsible="false">
                    @include('fuel-volume::entries.partials._grade-fields', [
                        'grade' => $grade,
                        'gradeRow' => $fuelVolumeEntry?->gradeRow($grade),
                        'previousVolume' => $previousReadingByGrade[$grade->value]['volume'],
                        'previousDate' => $previousReadingByGrade[$grade->value]['date'],
                    ])
                </x-form.section>
            @endforeach

            {{-- 5. Added Fuel — a delivery repeater per grade. --}}
            <x-form.section title="Added Fuel" :collapsible="false">
                <div class="space-y-6">
                    @foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade)
                        @php
                            $deliveries = $fuelVolumeEntry
                                ?->deliveriesFor($grade)->get()
                                ->map(fn ($delivery) => ['id' => $delivery->id, 'ticket_number' => $delivery->ticket_number, 'volume_ml' => $delivery->volume_ml->toLitres()])
                                ->all() ?? [];
                        @endphp
                        <div>
                            <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $grade->label() }}</h3>
                            <x-form.repeater
                                name="deliveries[{{ $grade->value }}]"
                                :min="0"
                                add-label="Add delivery"
                                :fields="[
                                    ['name' => 'ticket_number', 'label' => 'Ticket #', 'type' => 'text'],
                                    ['name' => 'volume_ml', 'label' => 'Volume (L)', 'type' => 'decimal'],
                                ]"
                                :initial="old('deliveries.'.$grade->value, $deliveries)"
                            />
                        </div>
                    @endforeach
                </div>
            </x-form.section>

            {{-- 6. Calculated — edit only, nothing to calculate against
                 an entry that doesn't exist yet. Collapsed by default on
                 every screen size (the same collapsible x-form.section
                 already used for the create/edit page's other panels,
                 just left closed) so a quick save isn't slowed down by
                 it, but present a tap away. --}}
            @if ($isEdit)
                <x-form.section title="Calculated" :open="false">
                    <div class="divide-y divide-gray-100">
                        @foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade)
                            @php $result = $dispensed[$grade->value]; @endphp
                            <div class="py-3 first:pt-0 last:pb-0">
                                <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $grade->label() }}</h3>
                                @if ($result->hasPrevious())
                                    <dl class="grid grid-cols-2 gap-y-1 text-sm">
                                        <dt class="text-gray-500">Previous reading</dt>
                                        <dd class="text-right tabular-nums text-gray-900">{{ $result->previousVolume->format() }} on {{ $result->previousDate->dateMedium() }}</dd>
                                        <dt class="text-gray-500">Dispensed since</dt>
                                        <dd class="text-right tabular-nums text-gray-900" x-text="formatLitres(dispensedPreview('{{ $grade->value }}'))">{{ $result->dispensed->format() }}</dd>
                                        @if ($result->gapDays !== 1)
                                            <dt class="text-gray-500">Gap</dt>
                                            <dd class="text-right tabular-nums text-gray-900">{{ $result->gapDays }} days</dd>
                                        @endif
                                    </dl>
                                    @if ($result->warning)
                                        <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ $result->warning }}</p>
                                    @endif
                                @else
                                    <p class="text-sm text-gray-500">No previous entry — this is the first reading for this grade.</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-form.section>
            @endif

            {{-- 7. Notes --}}
            <x-form.section title="Notes" :collapsible="false">
                <x-form.textarea label="Notes" name="notes" :value="$fuelVolumeEntry?->notes" :rows="3" />
            </x-form.section>
        </fieldset>

        @unless ($readOnly)
            <x-form.actions cancel-href="{{ route('fuel-volume.entries.index') }}" />
        @else
            <div class="mt-6 flex justify-end">
                <x-button variant="secondary" href="{{ route('fuel-volume.entries.index') }}">Back</x-button>
            </div>
        @endunless
    </form>
</div>
