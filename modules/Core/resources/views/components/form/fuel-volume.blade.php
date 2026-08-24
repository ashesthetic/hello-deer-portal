{{--
    Contract: `value` is always a plain decimal string ("40.00"), never a
    FuelVolume instance and never FuelVolume::format()'s locale-display
    string ("40.000 L"). Read direction — caller passes
    $model->volume_thousandths?->toLitres(). Write direction is untouched
    by this component: the form request / FuelVolumeCast::set() layer
    accepts the raw litres string and converts it via
    FuelVolume::fromLitres(...). See Modules\Core\ValueObjects\FuelVolume
    and Modules\Core\Casts\FuelVolumeCast — the same *_cents-named-field-
    holds-a-decimal-string contract x-form.money already uses, just
    litres rather than dollars.

    Entry here is 2 decimal places, not FuelVolume's own 3 (thousandths —
    pump-meter precision, see that value object's own docblock): this
    field is a hand-typed DAILY TOTAL transcribed from a printed report,
    not a raw per-transaction pump reading, so nearest-hundredth-of-a-
    litre is the precision a cashier actually has to type against. A
    2-decimal string still round-trips through FuelVolumeCast::set() ->
    FuelVolume::fromLitres(...) exactly (it pads the missing third decimal
    with a zero) — nothing about storage changes, just how many digits
    this field's own "shift" entry accepts.

    Entry is calculator/POS-style "shift" typing, not free text — see
    x-form.partials.decimal-field's docblock and
    modules/Core/resources/js/decimal-input.js. A volume can never be
    negative (a quantity, not a signed adjustment), so allow-negative is
    never passed here, the same reasoning x-form.money uses for cents.
--}}
@props(['label' => null, 'name', 'required' => false, 'help' => null, 'id' => null])
@php
    $id ??= $name;
    $value = old($name, $attributes->get('value'));
@endphp
<x-form.partials.field-wrapper :name="$name" :id="$id" :label="$label" :required="$required || $attributes->has('required')" :help="$help">
    <x-form.partials.decimal-field :name="$name" :id="$id" :value="$value" :scale="2" suffix="L" {{ $attributes->except('value') }} />
</x-form.partials.field-wrapper>
