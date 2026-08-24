/**
 * Core's shared Alpine registrations — imported once from the root
 * resources/js/app.js entry point, before Alpine.start() runs.
 */
import './datetime.js';
import formMultiselect from './form-multiselect.js';

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.data('formMultiselect', formMultiselect);
});
