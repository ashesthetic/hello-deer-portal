/**
 * Core's shared Alpine registrations — imported once from the root
 * resources/js/app.js entry point, before Alpine.start() runs.
 */
import './datetime.js';
import formMultiselect from './form-multiselect.js';
import decimalInput from './decimal-input.js';
import repeater from './repeater.js';
import timeField from './time-field.js';

document.addEventListener('alpine:init', () => {
    // eslint-disable-next-line no-undef
    Alpine.data('formMultiselect', formMultiselect);
    // eslint-disable-next-line no-undef
    Alpine.data('decimalInput', decimalInput);
    // eslint-disable-next-line no-undef
    Alpine.data('repeater', repeater);
    // eslint-disable-next-line no-undef
    Alpine.data('timeField', timeField);
});
