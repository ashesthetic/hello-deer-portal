<x-layouts.app :title="'Fuel Volume — '.$fuelVolumeEntry->business_date->dateMedium()">
    <x-page-header :title="$fuelVolumeEntry->business_date->dateMedium()" subtitle="Daily tank-gauge reading">
        <x-slot:actions>
            @if (! $fuelVolumeEntry->trashed())
                <x-button href="{{ route('fuel-volume.entries.edit', $fuelVolumeEntry) }}" variant="secondary">Edit</x-button>
            @endif
            <x-button href="{{ route('fuel-volume.entries.index') }}" variant="secondary">Back to list</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-status-badge :status="$fuelVolumeEntry->status" />
        <x-deleted-badge :record="$fuelVolumeEntry" />
    </div>

    <div class="space-y-4">
        <x-form.section title="Date & Status" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Business Date</dt>
                    <dd class="text-gray-900">{{ $fuelVolumeEntry->business_date->dateMedium() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Status</dt>
                    <dd class="text-gray-900">{{ $fuelVolumeEntry->status->label() }}</dd>
                </div>
            </dl>
        </x-form.section>

        {{-- Regular / Premium / Diesel — one subsection per grade
             (Modules\FuelVolume\Enums\FuelGrade). --}}
        @foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade)
            @php $gradeRow = $fuelVolumeEntry->gradeRow($grade); @endphp
            <x-form.section :title="$grade->label().' Fuel'" :collapsible="false">
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">TC Volume</dt>
                        <dd class="text-gray-900">{{ $gradeRow?->tc_volume_ml?->format() ?? '0.000 L' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Product Height</dt>
                        <dd class="text-gray-900">{{ $gradeRow?->product_height_mm_tenths?->format() ?? '0.00 cm' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Price</dt>
                        <dd class="text-gray-900">{{ $gradeRow?->price_per_litre_mills?->format() ?? '$0.000/L' }}</dd>
                    </div>
                </dl>
            </x-form.section>
        @endforeach

        {{-- Added Fuel — the delivery tickets themselves, not just the
             added_volume_ml rollup, so a reader can see which tickets
             actually made up that total. --}}
        <x-form.section title="Added Fuel" :collapsible="false">
            <div class="space-y-4">
                @foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade)
                    @php $deliveries = $fuelVolumeEntry->deliveriesFor($grade)->get(); @endphp
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $grade->label() }}</h3>
                        @forelse ($deliveries as $delivery)
                            <dl class="flex items-center justify-between gap-3 border-b border-gray-100 py-1.5 text-sm last:border-b-0">
                                <dt class="text-gray-700">{{ $delivery->ticket_number }}</dt>
                                <dd class="tabular-nums text-gray-900">{{ $delivery->volume_ml->format() }}</dd>
                            </dl>
                        @empty
                            <p class="text-sm text-gray-500">No deliveries recorded.</p>
                        @endforelse
                    </div>
                @endforeach
            </div>
        </x-form.section>

        {{-- Calculated — same FuelVolumeCalculator output the edit
             page's own Calculated panel renders, here read-only and
             always expanded (nothing left to type, so no reason to
             start it collapsed the way the edit form does). --}}
        <x-form.section title="Calculated" :collapsible="false">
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
                                <dd class="text-right tabular-nums text-gray-900">{{ $result->dispensed->format() }}</dd>
                                @if ($result->gapDays !== 1)
                                    <dt class="text-gray-500">Gap</dt>
                                    <dd class="text-right tabular-nums text-gray-900">{{ $result->gapDays }} days</dd>
                                @endif
                            </dl>
                            @if ($result->warning)
                                <p class="mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-800">{{ $result->warning }}</p>
                            @endif
                        @else
                            <p class="text-sm text-gray-500">No previous entry — this was the first reading for this grade.</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-form.section>

        <x-form.section title="Notes" :collapsible="false">
            <p class="whitespace-pre-line text-sm text-gray-900">{{ $fuelVolumeEntry->notes ?: '—' }}</p>
        </x-form.section>

        {{-- with-correlated: pulls in the three grade rows' (and any
             delivery tickets') own audit rows sharing this entry's save/
             delete correlation_id — see that component's own docblock. --}}
        <x-form.section title="Audit History" :collapsible="false">
            <x-audit-history :subject="$fuelVolumeEntry" :with-correlated="true" />
        </x-form.section>
    </div>
</x-layouts.app>
