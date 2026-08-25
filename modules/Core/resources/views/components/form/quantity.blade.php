{{--
    A generic scaled-decimal quantity field — scale/prefix/suffix are all
    caller-supplied, for a value whose display unit isn't already covered
    by x-form.money (dollars, 2 decimals) or x-form.fuel-volume (litres,
    2 decimals, hand-typed daily total). Built for the FuelVolume module's
    tank-gauge readings: TC volume (scale 3, suffix "L"), product height
    (scale 2, suffix "cm"), price per litre (scale 3, prefix "$", suffix
    "/L") — see .claude/rules/quantities.md.

    Same contract as every other scaled-decimal field: `value` is always
    a plain decimal string in the column's own display unit
    (FuelVolume::toLitres(), ProductHeight::toCentimetres(),
    FuelPrice::toDollarsPerLitre()), never that value object's own
    ->format() string ("40.000 L", "$1.459/L") — see
    docs/adr/0003-money-and-audit-trail.md's contract, which this field
    follows exactly. allow-negative defaults false — a quantity, not a
    signed adjustment, the same reasoning x-form.money/x-form.fuel-volume
    already use; pass it explicitly only if a future quantity genuinely
    needs it.
--}}
@props(['label' => null, 'name', 'required' => false, 'help' => null, 'id' => null, 'scale' => 3, 'prefix' => null, 'suffix' => null, 'allowNegative' => false])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <x-form.partials.decimal-field :name="$name" :id="$id" :value="$value" :scale="$scale" :prefix="$prefix" :suffix="$suffix" :allow-negative="$allowNegative" {{ $attributes->except('value') }} />
</x-form.partials.field-wrapper>
