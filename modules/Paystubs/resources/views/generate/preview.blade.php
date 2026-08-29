@php
    $money = fn (int $cents): string => \Modules\Core\ValueObjects\Money::fromCents($cents)->format();
@endphp
<x-layouts.app title="Preview Paystubs">
    <x-page-header
        title="Preview — {{ $preview->payDate->dateMedium() }}"
        subtitle="Period {{ $preview->periodStart->dayMonthLong() }} – {{ $preview->periodEnd->dayMonthLong() }} · Tax year {{ $preview->taxYear }} · Period {{ $preview->periodNumber }} of {{ \Modules\Paystubs\ValueObjects\PayPeriod::PERIODS_PER_YEAR }}"
    >
        <x-slot:actions>
            <x-button href="{{ route('paystubs.generate.index') }}" variant="secondary">Back</x-button>
        </x-slot:actions>
    </x-page-header>

    {{--
        Employees excluded from this run — always visible, never a
        silent drop, per the Phase 6 brief's own requirement.
    --}}
    @if (count($preview->exclusions) > 0)
        <x-card class="mb-4">
            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Excluded from this run ({{ count($preview->exclusions) }})</p>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($preview->exclusions as $exclusion)
                    <li class="flex items-center justify-between gap-3">
                        <span class="text-gray-900">{{ $exclusion->displayName }}</span>
                        <span class="text-gray-500">{{ $exclusion->reason->label() }}</span>
                    </li>
                @endforeach
            </ul>
        </x-card>
    @endif

    @if (count($preview->lines) === 0)
        <x-empty-state>Nobody is eligible for a paystub this pay date.</x-empty-state>
    @else
        {{--
            A genuine 2D grid — frozen employee-name column, horizontal
            scroll for the rest, per .claude/rules/tables.md. Read-only,
            so plain Blade loops (no Alpine), the same shape Employee's
            own schedules/show.blade.php uses.
        --}}
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr>
                        <th class="sticky left-0 top-0 z-20 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Employee</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Hours</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Wage</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Regular</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Vacation</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Gross</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">CPP</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">CPP2</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">EI</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Federal Tax</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Alberta Tax</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Total Ded.</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Net Pay</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($preview->lines as $line)
                        <tr>
                            <td class="sticky left-0 z-10 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 align-top font-medium text-gray-900">
                                {{ $line->displayName }}
                                @if ($line->reissueOfPaystubId)
                                    <span class="mt-0.5 block text-xs font-normal text-amber-700">Reissue of #{{ $line->reissueOfPaystubId }}</span>
                                @endif
                            </td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ \Modules\Core\Support\AppDate::duration($line->workedMinutes) }}</td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->hourlyWageCents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->regularPayCents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->vacationPayCents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top font-medium text-gray-900">{{ $money($line->result->grossPayCents) }}</td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->result->cpp1Cents) }}</td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $line->result->cpp2Cents > 0 ? $money($line->result->cpp2Cents) : '—' }}</td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->result->eiCents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->result->federalTaxCents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->result->provincialTaxCents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($line->result->totalDeductionsCents()) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top font-semibold text-gray-900">{{ $money($line->result->netPayCents()) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td class="sticky bottom-0 left-0 z-10 min-w-[10rem] border-t border-r border-gray-200 bg-gray-50 px-3 py-2 font-semibold text-gray-900">Total ({{ count($preview->lines) }})</td>
                        <td class="min-w-[6rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[6rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2 text-right font-semibold text-gray-900">{{ $money($preview->totalGrossCents()) }}</td>
                        <td class="min-w-[6rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[6rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[6rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2"></td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2 text-right font-semibold text-gray-900">{{ $money($preview->totalDeductionsCents()) }}</td>
                        <td class="min-w-[7rem] border-t border-gray-200 bg-gray-50 px-3 py-2 text-right font-semibold text-gray-900">{{ $money($preview->totalNetPayCents()) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="mt-4">
            <form method="POST" action="{{ route('paystubs.generate.confirm', ['payDate' => $preview->payDate->toDateString()]) }}">
                @csrf
                <x-button type="submit">Confirm &amp; generate {{ count($preview->lines) }} paystub(s)</x-button>
            </form>
        </div>
    @endif
</x-layouts.app>
