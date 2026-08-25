/**
 * FuelVolume's own Alpine registrations — imported once from the root
 * resources/js/app.js entry point, before Alpine.start() runs, the same
 * pattern Core's and Entry's own resources/js/app.js already establish.
 */
import fuelVolumeEntryForm from './fuel-volume-entry-form.js';

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.data('fuelVolumeEntryForm', fuelVolumeEntryForm);
});
