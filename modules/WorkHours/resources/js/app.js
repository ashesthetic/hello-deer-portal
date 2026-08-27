/**
 * WorkHours' own Alpine registrations — imported once from the root
 * resources/js/app.js entry point, before Alpine.start() runs, the
 * same pattern Core's/Entry's/FuelVolume's/Employee's own
 * resources/js/app.js already establish.
 */
import workHoursPushToolbar from './push-toolbar.js';

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.data('workHoursPushToolbar', workHoursPushToolbar);
});
