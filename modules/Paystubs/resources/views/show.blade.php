@php
    $money = fn (\Modules\Core\ValueObjects\Money $value): string => $value->format();
@endphp
<x-layouts.app title="Paystub — {{ $paystub->employee_display_name_snapshot }}">
    <div class="no-print">
        <x-page-header title="Paystub #{{ $paystub->id }}">
            <x-slot:actions>
                <x-button type="button" onclick="window.print()" variant="secondary">Print</x-button>
                @can('paystubs.void')
                    @if (! $paystub->trashed())
                        <x-button type="button" x-data @click="$dispatch('open-modal', 'void-paystub-{{ $paystub->id }}')" variant="danger">Void</x-button>
                    @endif
                @endcan
                <x-button href="{{ route('paystubs.index') }}" variant="secondary">Back to list</x-button>
            </x-slot:actions>
        </x-page-header>

        <div class="mb-4 flex flex-wrap items-center gap-3">
            <x-deleted-badge :record="$paystub" />
            @if ($paystub->reissueOf)
                <span class="text-sm text-gray-500">
                    Reissue of <a href="{{ route('paystubs.show', ['paystub' => $paystub->reissueOf->id]) }}" class="underline">paystub #{{ $paystub->reissueOf->id }}</a>
                </span>
            @endif
            @if ($paystub->reissuedBy)
                <span class="text-sm text-gray-500">
                    Superseded by <a href="{{ route('paystubs.show', ['paystub' => $paystub->reissuedBy->id]) }}" class="underline">paystub #{{ $paystub->reissuedBy->id }}</a>
                </span>
            @endif
        </div>
    </div>

    {{-- The document itself — everything below this point is what prints. --}}
    <x-card class="mx-auto max-w-2xl">
        <div class="flex items-start justify-between border-b border-gray-200 pb-4">
            <div>
                <p class="text-lg font-semibold text-gray-900">{{ $paystub->store->name ?? 'Hello Deer' }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Pay Stub</p>
                <p class="text-lg font-semibold text-gray-900">#{{ $paystub->id }}</p>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 border-b border-gray-200 py-4 md:grid-cols-2">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Employee</p>
                <p class="mt-1 text-sm text-gray-900">{{ $paystub->employee_display_name_snapshot }}</p>
                @if ($maskedSin)
                    <p class="mt-1 text-sm text-gray-500">SIN: <span class="font-mono">{{ $maskedSin }}</span></p>
                @endif
                <p class="mt-1 text-sm text-gray-500">Province: Alberta</p>
            </div>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Pay Period</p>
                <p class="mt-1 text-sm text-gray-900">Pay date: {{ $paystub->pay_date->dateMedium() }}</p>
                <p class="mt-1 text-sm text-gray-500">Period: {{ $paystub->period_start->dayMonthLong() }} – {{ $paystub->period_end->dayMonthLong() }}, {{ $paystub->tax_year }}</p>
                <p class="mt-1 text-sm text-gray-500">Frequency: Semi-monthly</p>
            </div>
        </div>

        <div class="border-b border-gray-200 py-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Earnings</p>
            <div class="mt-2 space-y-1 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-700">Regular ({{ \Modules\Core\Support\AppDate::duration($paystub->worked_minutes_snapshot->minutes()) }} @ {{ $money($paystub->hourly_wage_cents_snapshot) }}/hr)</span>
                    <span class="font-mono text-gray-900">{{ $money($paystub->regular_pay_cents) }}</span>
                </div>
                @if ($paystub->vacation_pay_cents->cents() > 0)
                    <div class="flex justify-between">
                        <span class="text-gray-700">Vacation Pay</span>
                        <span class="font-mono text-gray-900">{{ $money($paystub->vacation_pay_cents) }}</span>
                    </div>
                @endif
                <div class="flex justify-between border-t border-gray-100 pt-1 font-semibold">
                    <span class="text-gray-900">Gross Pay</span>
                    <span class="font-mono text-gray-900">{{ $money($paystub->gross_pay_cents) }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 border-b border-gray-200 py-4 md:grid-cols-2">
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Deductions — This Period</p>
                <div class="mt-2 space-y-1 text-sm">
                    <div class="flex justify-between"><span class="text-gray-700">CPP</span><span class="font-mono text-gray-900">{{ $money($paystub->cpp1_cents) }}</span></div>
                    @if ($paystub->cpp2_cents->cents() > 0)
                        <div class="flex justify-between"><span class="text-gray-700">CPP2</span><span class="font-mono text-gray-900">{{ $money($paystub->cpp2_cents) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span class="text-gray-700">EI Premium</span><span class="font-mono text-gray-900">{{ $money($paystub->ei_cents) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-700">Federal Income Tax</span><span class="font-mono text-gray-900">{{ $money($paystub->federal_tax_cents) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-700">Alberta Provincial Tax</span><span class="font-mono text-gray-900">{{ $money($paystub->provincial_tax_cents) }}</span></div>
                    <div class="flex justify-between border-t border-gray-100 pt-1 font-semibold"><span class="text-gray-900">Total Deductions</span><span class="font-mono text-gray-900">{{ $money($paystub->total_deductions_cents) }}</span></div>
                </div>
            </div>
            <div>
                <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Year-to-Date Totals</p>
                <div class="mt-2 space-y-1 text-sm">
                    <div class="flex justify-between"><span class="text-gray-700">YTD Gross</span><span class="font-mono text-gray-900">{{ $money($paystub->ytd_gross_cents) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-700">YTD CPP</span><span class="font-mono text-gray-900">{{ $money($paystub->ytd_cpp1_cents) }}</span></div>
                    @if ($paystub->ytd_cpp2_cents->cents() > 0)
                        <div class="flex justify-between"><span class="text-gray-700">YTD CPP2</span><span class="font-mono text-gray-900">{{ $money($paystub->ytd_cpp2_cents) }}</span></div>
                    @endif
                    <div class="flex justify-between"><span class="text-gray-700">YTD EI</span><span class="font-mono text-gray-900">{{ $money($paystub->ytd_ei_cents) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-700">YTD Federal Tax</span><span class="font-mono text-gray-900">{{ $money($paystub->ytd_federal_tax_cents) }}</span></div>
                    <div class="flex justify-between"><span class="text-gray-700">YTD Alberta Tax</span><span class="font-mono text-gray-900">{{ $money($paystub->ytd_provincial_tax_cents) }}</span></div>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between pt-4">
            <span class="text-base font-semibold uppercase tracking-wide text-gray-900">Net Pay</span>
            <span class="font-mono text-xl font-bold text-gray-900">{{ $money($paystub->net_pay_cents) }}</span>
        </div>

        <p class="no-print mt-6 text-xs text-gray-400">
            Generated <x-datetime :value="$paystub->generated_at" format="dateTimeMedium" /> by {{ $paystub->generator->name ?? 'a former user' }}.
        </p>
    </x-card>

    @can('paystubs.void')
        @if (! $paystub->trashed())
            <x-modal :name="'void-paystub-'.$paystub->id" title="Void paystub">
                @include('paystubs::partials._void-modal', ['paystub' => $paystub])
            </x-modal>
        @endif
    @endcan

    <style>
        @media print {
            .no-print { display: none !important; }
        }
    </style>
</x-layouts.app>
