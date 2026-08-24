{{--
    One fuel grade's fields — rendered four times (regular, midgrade,
    premium, diesel) from the same partial and Modules\Entry\Enums\
    FuelGrade's case list, so the four subsections can't drift apart, the
    same reasoning _card-transaction-fields.blade.php already established
    for Terminal/CardBrand. `$grade` is a Modules\Entry\Enums\FuelGrade
    case; `$fuelSale` is the existing DailyEntryFuelSale row for pre-fill
    on edit, or null on create/for a grade with no row yet.

    old()/value are resolved into plain PHP variables in a php block
    below, not inline inside a :value="..." attribute — Blade's
    component-tag attribute compiler does not reliably evaluate a PHP
    string built from escaped double quotes inside an already-double-
    quoted attribute (confirmed elsewhere in this module; see
    _card-transaction-fields.blade.php's own docblock for the full
    explanation, which this file avoids re-deriving).

    Average price is NOT a form field — it's a read-only, live-computed
    display (sale / quantity), the same "computed total" treatment Total
    GST and Loyalty Total already get in _form.blade.php, just per-grade
    here. See daily-entry-form.js's avgPriceThousandthsFor()/
    formatFuelPrice() for the live JS side; the server-side value comes
    from DailyEntryFuelSale::avg_price on the show page instead.
--}}
@props(['grade', 'fuelSale' => null])
@php
    $bracketPrefix = "fuel_sales[{$grade->value}]";
    $dotPrefix = "fuel_sales.{$grade->value}";
    $volumeValue = old("{$dotPrefix}.volume_thousandths", $fuelSale?->volume_thousandths?->toLitres());
    $saleValue = old("{$dotPrefix}.sale_cents", $fuelSale?->sale_cents?->toDecimalString());
@endphp
<div class="grid gap-4 sm:grid-cols-3">
    <x-form.fuel-volume label="Quantity (L)" name="{{ $bracketPrefix }}[volume_thousandths]" :value="$volumeValue" />
    <x-form.money label="Total Sale" name="{{ $bracketPrefix }}[sale_cents]" :value="$saleValue" />
    <div>
        <div class="mb-1 block text-sm font-medium text-gray-700">Avg Price</div>
        <div class="flex min-h-11 items-center justify-end rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-right text-base tabular-nums text-gray-500">
            <span x-text="formatFuelPrice(avgPriceThousandthsFor('{{ $grade->value }}'))"></span>
        </div>
    </div>
</div>
