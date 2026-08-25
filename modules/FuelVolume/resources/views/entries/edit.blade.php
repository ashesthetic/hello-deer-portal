<x-layouts.app :title="'Edit Fuel Volume — '.$fuelVolumeEntry->business_date->dateMedium()">
    <x-page-header :title="'Edit Fuel Volume — '.$fuelVolumeEntry->business_date->dateMedium()" />

    @include('fuel-volume::entries.partials._form', [
        'fuelVolumeEntry' => $fuelVolumeEntry,
        'dispensed' => $dispensed,
        'readOnly' => $readOnly,
    ])
</x-layouts.app>
