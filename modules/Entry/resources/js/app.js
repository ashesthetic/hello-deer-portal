/**
 * Entry's own Alpine registrations — imported once from the root
 * resources/js/app.js entry point, before Alpine.start() runs, the same
 * pattern Core's own resources/js/app.js already establishes.
 */
import dailyEntryForm from './daily-entry-form.js';

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.data('dailyEntryForm', dailyEntryForm);
});
