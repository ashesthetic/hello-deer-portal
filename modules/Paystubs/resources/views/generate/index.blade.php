@php
    // Plain list, not a wide matrix — <x-table> is the right default
    // here (.claude/rules/tables.md), unlike the preview page below it.
    $tableColumns = [
        ['key' => 'pay_date', 'label' => 'Pay date'],
        ['key' => 'period', 'label' => 'Period'],
        ['key' => 'employees', 'label' => 'Employees'],
        ['key' => 'status', 'label' => 'Status', 'raw' => true],
        ['key' => 'action', 'label' => '', 'raw' => true],
    ];

    $statusBadge = fn (\Modules\Paystubs\Enums\PayDateStatus $status): string => '<span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset '.$status->badge().'">'.e($status->label()).'</span>';

    $tableRows = collect($pendingPayDates)->map(fn (\Modules\Paystubs\DTOs\PendingPayDate $pending): array => [
        'pay_date' => $pending->payDate->dateMedium(),
        'period' => $pending->periodStart->dayMonth().' – '.$pending->periodEnd->dayMonth(),
        'employees' => "{$pending->generatedCount} / {$pending->eligibleCount}",
        'status' => $statusBadge($pending->status),
        'action' => '<a href="'.route('paystubs.generate.preview', ['payDate' => $pending->payDate->toDateString()]).'" class="text-sm font-medium text-gray-600 hover:text-gray-900">Review &amp; generate</a>',
    ]);
@endphp
<x-layouts.app title="Generate Paystubs">
    <x-page-header title="Generate Paystubs" subtitle="Pay dates awaiting paystubs, from the configured payroll start date." />

    <x-table
        :columns="$tableColumns"
        :rows="$tableRows"
        empty="Nothing to generate — every pay date is fully paid out."
    />
</x-layouts.app>
