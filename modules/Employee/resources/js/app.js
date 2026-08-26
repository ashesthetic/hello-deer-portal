/**
 * Employee's own Alpine registrations — imported once from the root
 * resources/js/app.js entry point, before Alpine.start() runs, the same
 * pattern Core's/Entry's/FuelVolume's own resources/js/app.js already
 * establish.
 */
import scheduleGrid from './schedule-editor.js';

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.data('scheduleGrid', scheduleGrid);
});
