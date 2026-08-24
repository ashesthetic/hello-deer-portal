/**
 * x-form.money / x-form.percentage's Alpine state — calculator/POS-style
 * "shift" entry: digits type in from the right and push existing digits
 * left through a fixed decimal point, so the field never needs a literal
 * `.` keystroke (type "4" -> "0.04", then "5" -> "0.45", then "9" ->
 * "9.45"). `-` toggles sign on a field that allows negative values
 * (x-form.percentage; never x-form.money, see docs/adr/0003-money-and-
 * audit-trail.md). Shared by both via
 * modules/Core/resources/views/components/form/partials/decimal-field.blade.php
 * — x-form.fuel-volume (litres, 2 decimals) reuses this same
 * partial+module with its own `scale` rather than hand-rolling input
 * handling again.
 *
 * Uses the `beforeinput` event (inputType + data) rather than `keydown` —
 * confirmed Android/Gboard-style mobile IMEs often report
 * `event.key === 'Unidentified'` on keydown, which would silently break
 * entry on exactly the phone-at-the-counter case this app is built for.
 * beforeinput reports real inserted/deleted content under IME composition
 * too, and folds paste in as just another insert — no separate handler
 * needed.
 */

// Generous cap on the digit buffer so a pathological paste can't grow it
// unboundedly; well beyond any real dollar/percent amount this app deals in.
const MAX_DIGITS = 15;

const INSERT_INPUT_TYPES = new Set([
    'insertText',
    'insertFromPaste',
    'insertCompositionText',
    'insertReplacementText',
]);

const DELETE_INPUT_TYPES = new Set(['deleteContentBackward', 'deleteContentForward', 'deleteByCut']);

/**
 * @param {string} value plain decimal string ("18.50", "-5.25", "" or null)
 * @param {number} scale decimal places
 * @returns {{ digits: string, negative: boolean }}
 */
export function parseDecimalString(value, scale) {
    const str = String(value ?? '').trim();

    if (str === '') {
        return { digits: '', negative: false };
    }

    const negative = str.startsWith('-');
    const unsigned = str.replace(/^-/, '');
    const [intPart = '0', fracPart = ''] = unsigned.split('.');
    const fracPadded = (fracPart + '0'.repeat(scale)).slice(0, scale);
    const digits = (intPart + fracPadded).replace(/^0+(?=\d)/, '');

    return { digits, negative };
}

/**
 * @param {string} digits
 * @param {boolean} negative
 * @param {number} scale
 * @returns {string} plain decimal string, or '' when digits is empty
 */
export function formatDigits(digits, negative, scale) {
    if (digits === '') {
        return '';
    }

    const padded = digits.padStart(scale + 1, '0');
    const splitAt = padded.length - scale;
    const intPart = padded.slice(0, splitAt).replace(/^0+(?=\d)/, '');
    const fracPart = padded.slice(splitAt);
    const sign = negative ? '-' : '';

    return scale > 0 ? `${sign}${intPart}.${fracPart}` : `${sign}${intPart}`;
}

export default function decimalInput(initialValue, { scale = 2, allowNegative = false, name = null } = {}) {
    return {
        digits: '',
        negative: false,

        init() {
            const parsed = parseDecimalString(initialValue, scale);
            this.digits = parsed.digits;
            this.negative = allowNegative && parsed.negative;

            // Dispatches a real, bubbling CustomEvent on every value
            // change — not this component's own concern to consume, but
            // the one hook a page that needs a live computed total
            // (Daily Data's reconciliation panel, e.g.) can listen for
            // on an ancestor element, since each x-form.money/percentage
            // instance is its own isolated Alpine scope and a parent
            // can't otherwise reach into its digits/negative state.
            // `name` is optional — a field with no name (a gallery demo,
            // e.g.) just never dispatches.
            if (name) {
                this.$watch('display', (value) => {
                    this.$dispatch('decimal-input-change', { name, value });
                });
            }
        },

        get display() {
            return formatDigits(this.digits, this.negative, scale);
        },

        handleBeforeInput(event) {
            event.preventDefault();

            const { inputType, data } = event;

            if (INSERT_INPUT_TYPES.has(inputType)) {
                const inserted = data ?? '';

                if (allowNegative && inserted.includes('-')) {
                    this.negative = !this.negative;
                }

                const newDigits = inserted.replace(/\D/g, '');

                if (newDigits !== '') {
                    this.digits = (this.digits + newDigits).slice(-MAX_DIGITS);
                }

                return;
            }

            if (DELETE_INPUT_TYPES.has(inputType)) {
                this.digits = this.digits.slice(0, -1);
            }
        },

        handleKeydown(event) {
            if (event.key === 'Escape') {
                this.digits = '';
                this.negative = false;
            }
        },
    };
}
