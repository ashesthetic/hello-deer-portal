@php
    $money = fn (\Modules\Core\ValueObjects\Money $value): string => $value->format();
@endphp
<x-layouts.app title="All Paystubs">
    <x-page-header title="All Paystubs">
        <x-slot:actions>
            <x-button href="{{ route('paystubs.generate.index') }}" variant="secondary">Generate Paystubs</x-button>
        </x-slot:actions>
    </x-page-header>

    <x-deleted-records-banner />

    <form method="GET" class="mb-4 grid grid-cols-1 gap-3 md:grid-cols-4">
        <x-form.select
            name="user_id"
            label="Employee"
            placeholder="All"
            :value="$filters['user_id'] ?? null"
            :options="$employees->mapWithKeys(fn ($employee) => [$employee->id => $employee->name])"
        />
        <x-form.date name="pay_date" label="Pay date" :value="$filters['pay_date'] ?? null" />
        <x-form.select
            name="tax_year"
            label="Tax year"
            placeholder="All"
            :value="$filters['tax_year'] ?? null"
            :options="$taxYears->mapWithKeys(fn ($year) => [$year => (string) $year])"
        />
        <div class="flex items-end gap-2">
            <x-button type="submit" variant="secondary">Filter</x-button>
            <x-button href="{{ route('paystubs.index') }}" variant="secondary">Reset</x-button>
        </div>
    </form>

    @if ($paystubs->isEmpty())
        <x-empty-state>No paystubs match these filters.</x-empty-state>
    @else
        {{--
            A genuine reason for the frozen-column pattern here rather
            than <x-table>: this list carries enough money columns
            (gross/deductions/net) that a plain stacked-card mobile
            fallback would lose the at-a-glance row shape the same way
            a real matrix would — see .claude/rules/tables.md.
        --}}
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr>
                        <th class="sticky left-0 top-0 z-20 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Employee</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Pay date</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Tax year</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Gross</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Total Ded.</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Net Pay</th>
                        <th class="sticky top-0 z-10 min-w-[6rem] border-b border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Status</th>
                        <th class="sticky top-0 z-10 min-w-[4rem] border-b border-gray-200 bg-white px-3 py-2"><span class="sr-only">View</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($paystubs as $paystub)
                        <tr>
                            <td class="sticky left-0 z-10 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 align-top font-medium text-gray-900">{{ $paystub->employee_display_name_snapshot }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 align-top text-gray-700">{{ $paystub->pay_date->dateMedium() }}</td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 align-top text-gray-700">{{ $paystub->tax_year }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top font-medium text-gray-900">{{ $money($paystub->gross_pay_cents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($paystub->total_deductions_cents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top font-semibold text-gray-900">{{ $money($paystub->net_pay_cents) }}</td>
                            <td class="min-w-[6rem] border-b border-gray-100 px-3 py-2 align-top"><x-deleted-badge :record="$paystub" /></td>
                            <td class="min-w-[4rem] border-b border-gray-100 px-3 py-2 align-top text-right">
                                <a href="{{ route('paystubs.show', ['paystub' => $paystub->id]) }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">View</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $paystubs->links() }}
        </div>
    @endif
</x-layouts.app>
