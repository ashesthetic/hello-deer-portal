/**
 * FuelVolume's create/edit form — one Alpine scope spanning every grade
 * panel so the Calculated section's dispensed figure can update live as
 * TC Volume is typed, the same event-listening pattern (native `input`
 * bubbling for a plain field) Daily Data's own dailyEntryForm already
 * establishes — see that file's own docblock for why listening for
 * bubbled events is the mechanism rather than a shared x-model, since
 * each x-form.quantity instance is its own isolated Alpine scope.
 *
 * Mirrors FuelVolumeCalculator::forGrade()'s formula exactly, in JS, for
 * this live client-side preview — the same kind of intentional, accepted
 * PHP/JS duplication resources/js/datetime.js already carries for
 * AppDate. Server-side recalculation on save/read is authoritative
 * regardless — this never blocks the submit button.
 *
 * addedVolumeLitres is deliberately frozen at page-load (the server's
 * last-known added_volume_ml rollup, or 0 on create), not recomputed
 * live from the Added Fuel delivery repeater rows as they're added/
 * removed — a delivery ticket is typed rarely, unlike TC Volume (the
 * field this preview exists to sanity-check while the cashier is
 * actively typing it), and each repeater row lives in its own isolated
 * Alpine scope with no aggregate-sum event to listen for (repeater-change
 * only reports a row count, not a sum) — a reasonable trade for what's
 * already a non-authoritative helper figure.
 */

function litresFromDecimalString(value) {
    const n = parseFloat(value);

    return Number.isFinite(n) ? n : 0;
}

/**
 * @param {{
 *   initialFields?: Object<string, string>,
 *   previousVolumeLitres?: Object<string, number|null>,
 *   addedVolumeLitres?: Object<string, number>,
 * }} config
 */
export default function fuelVolumeEntryForm({ initialFields = {}, previousVolumeLitres = {}, addedVolumeLitres = {} } = {}) {
    return {
        fields: { ...initialFields },
        previousVolumeLitres,
        addedVolumeLitres,

        onNativeInput(event) {
            const { name, value } = event.target;

            if (name) {
                this.fields[name] = value;
            }
        },

        currentVolumeLitres(grade) {
            return litresFromDecimalString(this.fields[`grades[${grade}][tc_volume_ml]`] ?? '0');
        },

        /**
         * previous + added − current, matching
         * FuelVolumeCalculator::forGrade() exactly. null when there's no
         * previous reading to compare against (a first-ever entry for
         * this grade) — rendered as "—", never a number pretending to
         * mean something.
         */
        dispensedPreview(grade) {
            const previous = this.previousVolumeLitres[grade];

            if (previous === null || previous === undefined) {
                return null;
            }

            const added = this.addedVolumeLitres[grade] ?? 0;

            return previous + added - this.currentVolumeLitres(grade);
        },

        formatLitres(value) {
            if (value === null) {
                return '—';
            }

            return `${value.toLocaleString('en-CA', { minimumFractionDigits: 3, maximumFractionDigits: 3 })} L`;
        },
    };
}
