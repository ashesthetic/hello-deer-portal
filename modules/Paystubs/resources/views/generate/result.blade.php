@php
    $money = fn (\Modules\Core\ValueObjects\Money $value): string => $value->format();
@endphp
<x-layouts.app title="Paystubs Generated">
    <x-page-header title="Generated — {{ $payDate->dateMedium() }}" subtitle="{{ $paystubs->count() }} paystub(s) for this pay date.">
        <x-slot:actions>
            <x-button href="{{ route('paystubs.generate.index') }}" variant="secondary">Back to Generate</x-button>
        </x-slot:actions>
    </x-page-header>

    @if ($paystubs->isEmpty())
        <x-empty-state>No paystubs found for this pay date.</x-empty-state>
    @else
        {{-- Same frozen-column shape as the preview page — read-only, persisted data. --}}
        <div class="overflow-x-auto rounded-lg border border-gray-200">
            <table class="w-full border-collapse text-sm">
                <thead>
                    <tr>
                        <th class="sticky left-0 top-0 z-20 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Employee</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Gross</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Total Ded.</th>
                        <th class="sticky top-0 z-10 min-w-[7rem] border-b border-gray-200 bg-white px-3 py-2 text-right font-semibold text-gray-900">Net Pay</th>
                        <th class="sticky top-0 z-10 min-w-[8rem] border-b border-gray-200 bg-white px-3 py-2 text-left font-semibold text-gray-900">Generated</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($paystubs as $paystub)
                        <tr>
                            <td class="sticky left-0 z-10 min-w-[10rem] border-b border-r border-gray-200 bg-white px-3 py-2 align-top font-medium text-gray-900">{{ $paystub->employee_display_name_snapshot }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top font-medium text-gray-900">{{ $money($paystub->gross_pay_cents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top text-gray-700">{{ $money($paystub->total_deductions_cents) }}</td>
                            <td class="min-w-[7rem] border-b border-gray-100 px-3 py-2 text-right align-top font-semibold text-gray-900">{{ $money($paystub->net_pay_cents) }}</td>
                            <td class="min-w-[8rem] border-b border-gray-100 px-3 py-2 align-top text-gray-500"><x-datetime :value="$paystub->generated_at" format="dateTimeMedium" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
