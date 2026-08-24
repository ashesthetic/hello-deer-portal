@props([
    'prefix' => '',
    'streetAddressValue' => null,
    'postalCodeValue' => null,
    'provinceValue' => null,
    'countryValue' => null,
])
@php
    $streetField = $prefix.'street_address';
    $postalField = $prefix.'postal_code';
    $provinceField = $prefix.'province';
    $countryField = $prefix.'country';

    // One JSON map, {CA: [{value,label}, ...], US: [...]}, computed once
    // server-side from the real enum — Alpine filters client-side so
    // switching country never needs a round-trip. The server-side
    // ValidationRule (Modules\Core\Rules\PostalCode) and the
    // province-matches-country check re-derive against the same enum
    // independently — this JSON is a display convenience only, never
    // trusted as validation.
    $provincesByCountry = collect(\Modules\Core\Enums\Country::cases())->mapWithKeys(
        fn (\Modules\Core\Enums\Country $country) => [
            $country->value => collect(\Modules\Users\Enums\Province::forCountry($country))
                ->map(fn (\Modules\Users\Enums\Province $province) => ['value' => $province->value, 'label' => $province->label()])
                ->values(),
        ]
    );
@endphp
<div
    x-data="{
        country: @js(old($countryField, $countryValue ?? '')),
        province: @js(old($provinceField, $provinceValue ?? '')),
        provincesByCountry: @js($provincesByCountry),
        get provinceOptions() { return this.provincesByCountry[this.country] ?? []; },
    }"
    x-init="if (! provinceOptions.some((p) => p.value === province)) province = ''"
    class="space-y-4"
>
    <x-form.input label="Street Address" :name="$streetField" :value="old($streetField, $streetAddressValue)" />

    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <x-form.select label="Country" :name="$countryField" x-model="country">
            <option value="">Select…</option>
            @foreach (\Modules\Core\Enums\Country::cases() as $country)
                <option value="{{ $country->value }}">{{ $country->label() }}</option>
            @endforeach
        </x-form.select>

        <x-form.select label="Province / State" :name="$provinceField" x-model="province">
            <option value="">Select…</option>
            <template x-for="p in provinceOptions" :key="p.value">
                <option :value="p.value" x-text="p.label"></option>
            </template>
        </x-form.select>
    </div>

    <x-form.input label="Postal / ZIP Code" :name="$postalField" :value="old($postalField, $postalCodeValue)" />
</div>
