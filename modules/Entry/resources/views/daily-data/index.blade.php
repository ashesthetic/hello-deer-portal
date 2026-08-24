@php
    // Built as plain PHP variables here, not inline inside the
    // <x-table> tag's own :rows="..." attribute — Blade's component-tag
    // attribute compiler does not reliably evaluate a PHP string built
    // from escaped quotes inside an already-quoted attribute (the same
    // class of bug modules/Entry/resources/views/daily-data/partials/
    // _card-transaction-fields.blade.php hit in Phase 3 — see that
    // file's own comment for the fuller explanation).
    $tableColumns = [
        ['key' => 'business_date', 'label' => 'Business Date'],
        ['key' => 'status', 'label' => 'Status', 'raw' => true],
        ['key' => 'total_sales', 'label' => 'Total Sales'],
        ['key' => 'total_gst', 'label' => 'Total GST'],
        ['key' => 'total_transactions', 'label' => 'Transactions'],
        ['key' => 'balanced', 'label' => 'Balanced', 'raw' => true],
    ];

    $balancedBadge = '<span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">Balanced</span>';
    $unbalancedBadge = '<span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Unbalanced</span>';

    $tableRows = $entries->getCollection()->map(function ($entry) use ($balancedBadge, $unbalancedBadge): array {
        // Inlined rather than view('components.status-badge', ...) — an
        // anonymous Blade component isn't resolvable through the
        // ordinary view() dot-path helper, only the <x-status-badge>
        // tag itself; the raw:true column below needs a plain string.
        $statusBadge = '<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset '.$entry->status->badge().'">'.$entry->status->label().'</span>';

        return [
            'business_date' => $entry->business_date->dateMedium(),
            'status' => $statusBadge,
            'total_sales' => $entry->total_sales_cents->format(),
            'total_gst' => $entry->total_gst_cents->format(),
            'total_transactions' => $entry->total_transactions,
            'balanced' => $entry->variance_cents->isZero() ? $balancedBadge : $unbalancedBadge,
            'model' => $entry,
        ];
    });
@endphp
<x-layouts.app title="Daily Data">
    <x-page-header title="Daily Data" subtitle="Daily till/shift entry">
        <x-slot:actions>
            <x-button href="{{ route('entry.daily-data.create') }}">New entry</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-deleted-records-banner />

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-4">
        <x-form.input type="month" name="month" label="Month" :value="request('month', $monthValue)" />
        <x-form.select name="status" label="Status" :options="['draft' => 'Draft', 'complete' => 'Complete']" placeholder="All statuses" :value="request('status')" />
        <div class="flex items-end gap-2">
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('entry.daily-data.index') }}" variant="secondary">Reset</x-button>
        </div>
        @can('view-deleted-records')
            <div class="flex items-end">
                <a href="{{ request()->fullUrlWithQuery(['with_deleted' => 1]) }}" class="text-sm text-gray-500 underline">Show deleted</a>
            </div>
        @endcan
    </form>

    <x-card class="mb-4">
        <dl class="grid grid-cols-2 gap-4 sm:grid-cols-4">
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Entries</dt>
                <dd class="text-lg font-semibold text-gray-900">{{ $monthTotals['count'] }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Sales</dt>
                <dd class="text-lg font-semibold text-gray-900">{{ $monthTotals['total_sales_cents']->format() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Total GST</dt>
                <dd class="text-lg font-semibold text-gray-900">{{ $monthTotals['total_gst_cents']->format() }}</dd>
            </div>
            <div>
                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Transactions</dt>
                <dd class="text-lg font-semibold text-gray-900">{{ $monthTotals['total_transactions'] }}</dd>
            </div>
        </dl>
    </x-card>

    <x-table
        :columns="$tableColumns"
        :rows="$tableRows"
        :actions="fn ($row) => view('entry::daily-data.partials.row-actions', ['dailyEntry' => $row['model']])->render()"
        empty="No daily entries found for this month."
    />

    <div class="mt-4">
        {{ $entries->links() }}
    </div>
</x-layouts.app>
