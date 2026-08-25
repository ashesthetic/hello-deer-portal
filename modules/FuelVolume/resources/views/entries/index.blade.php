@php
    // Plain PHP variables, not inline inside <x-table>'s own :rows="..."
    // attribute — Blade's component-tag attribute compiler doesn't
    // reliably evaluate a PHP string built from escaped quotes inside an
    // already-quoted attribute, the same class of bug Daily Data's own
    // index.blade.php avoids the same way.
    $tableColumns = [
        ['key' => 'business_date', 'label' => 'Business Date'],
        ['key' => 'status', 'label' => 'Status', 'raw' => true],
        ['key' => 'regular_tc', 'label' => 'Regular TC'],
        ['key' => 'regular_price', 'label' => 'Regular $/L'],
        ['key' => 'premium_tc', 'label' => 'Premium TC'],
        ['key' => 'premium_price', 'label' => 'Premium $/L'],
        ['key' => 'diesel_tc', 'label' => 'Diesel TC'],
        ['key' => 'diesel_price', 'label' => 'Diesel $/L'],
    ];

    $tableRows = $entries->getCollection()->map(function ($entry): array {
        $statusBadge = '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.$entry->status->badge().'">'.$entry->status->label().'</span>';

        $row = [
            'business_date' => $entry->business_date->dateMedium(),
            'status' => $statusBadge,
            'model' => $entry,
        ];

        foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade) {
            $gradeRow = $entry->gradeRow($grade);
            $row["{$grade->value}_tc"] = $gradeRow?->tc_volume_ml?->format() ?? '—';
            $row["{$grade->value}_price"] = $gradeRow?->price_per_litre_mills?->format() ?? '—';
        }

        return $row;
    });
@endphp
<x-layouts.app title="Fuel Volume">
    <x-page-header title="Fuel Volume" subtitle="Daily tank-gauge reading">
        <x-slot:actions>
            @can('manage-fuel-volume')
                <x-button href="{{ route('fuel-volume.entries.create') }}">Add entry</x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <x-deleted-records-banner />

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-4">
        <x-form.input type="month" name="month" label="Month" :value="request('month', $monthValue)" />
        <x-form.select name="status" label="Status" :options="['draft' => 'Draft', 'complete' => 'Complete']" placeholder="All statuses" :value="request('status')" />
        <div class="flex items-end gap-2">
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('fuel-volume.entries.index') }}" variant="secondary">Reset</x-button>
        </div>
        @can('view-deleted-records')
            <div class="flex items-end">
                <a href="{{ request()->fullUrlWithQuery(['with_deleted' => 1]) }}" class="text-sm text-gray-500 underline">Show deleted</a>
            </div>
        @endcan
    </form>

    {{-- Month header strip — total dispensed per grade across the whole
         month, independent of pagination below (see
         FuelVolumeEntryController::monthTotalsByGrade()'s own docblock).
         A first-ever entry contributes nothing rather than an error. --}}
    <x-card class="mb-4">
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-3">
            @foreach (\Modules\FuelVolume\Enums\FuelGrade::cases() as $grade)
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $grade->label() }} Dispensed</dt>
                    <dd class="text-lg font-semibold text-gray-900">{{ $monthTotalsByGrade[$grade->value]->format() }}</dd>
                </div>
            @endforeach
        </dl>
    </x-card>

    <x-table
        :columns="$tableColumns"
        :rows="$tableRows"
        :actions="fn ($row) => view('fuel-volume::entries.partials.row-actions', ['fuelVolumeEntry' => $row['model']])->render()"
        empty="No fuel volume entries found for this month."
    />

    <div class="mt-4">
        {{ $entries->links() }}
    </div>
</x-layouts.app>
