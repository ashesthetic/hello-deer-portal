{{--
    One fuel grade's fields — rendered three times (regular, premium,
    diesel) from the same partial and Modules\FuelVolume\Enums\FuelGrade's
    case list, so the three subsections can't drift apart — same
    reasoning Daily Data's _fuel-grade-fields.blade.php already
    established for its own four grades.

    $grade is a FuelGrade case. $gradeRow is the existing
    FuelVolumeEntryGrade row for pre-fill on edit — always present once
    an entry exists (all three rows are created alongside the parent,
    see that table's own migration docblock) — or null on create.

    $previousVolume/$previousDate are plain scalars, not a model
    instance, deliberately — the create page's previous reading comes
    from FuelVolumeCalculator::previousGradeRow() (a FuelVolumeEntryGrade)
    while the edit page's comes from FuelVolumeCalculator::forGrade()'s
    own DTO; passing the two already-unwrapped values lets both call
    sites share this one partial without it caring which. null/null means
    a first-ever entry for this grade — shown as inline helper text under
    TC Volume so a wildly wrong entry is visible while typing, not just
    after saving.

    old()/value are resolved into plain PHP variables below, not inline
    inside a :value="..." attribute — see
    modules/Entry/resources/views/daily-data/partials/
    _card-transaction-fields.blade.php's own docblock for why Blade's
    component-tag attribute compiler doesn't reliably evaluate a PHP
    string built from escaped double quotes inside an already-double-
    quoted attribute.
--}}
@props(['grade', 'gradeRow' => null, 'previousVolume' => null, 'previousDate' => null])
@php
    $prefix = "grades[{$grade->value}]";
    $tcVolumeValue = old("{$prefix}.tc_volume_ml", $gradeRow?->tc_volume_ml?->toLitres());
    $heightValue = old("{$prefix}.product_height_mm_tenths", $gradeRow?->product_height_mm_tenths?->toCentimetres());
    $priceValue = old("{$prefix}.price_per_litre_mills", $gradeRow?->price_per_litre_mills?->toDollarsPerLitre());

    $previousHelp = $previousVolume !== null
        ? 'Previous reading: '.$previousVolume->format().' on '.$previousDate->dateMedium()
        : 'No previous reading yet — this will be the first entry for this grade.';
@endphp
{{-- Not marked `required` — completeness is conditional on status
    (draft skips it, server-side), the same reasoning Daily Data's own
    money/fuel-volume fields aren't marked required either; a hardcoded
    HTML `required` would block a draft save regardless of status. --}}
<div class="grid gap-4 sm:grid-cols-3">
    <x-form.quantity label="TC Volume" name="{{ $prefix }}[tc_volume_ml]" :scale="3" suffix="L" :value="$tcVolumeValue" :help="$previousHelp" />
    <x-form.quantity label="Product Height" name="{{ $prefix }}[product_height_mm_tenths]" :scale="2" suffix="cm" :value="$heightValue" />
    <x-form.quantity label="Price" name="{{ $prefix }}[price_per_litre_mills]" :scale="3" prefix="$" suffix="/L" :value="$priceValue" />
</div>
