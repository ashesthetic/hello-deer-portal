/**
 * x-time-field's Alpine state — a combobox (generated presets + a
 * lenient typed value), not a plain select. Client-side parsing here is
 * for immediate display feedback only; the server (AppDate-adjacent
 * time normalization on the receiving form request) is always the
 * authoritative parse — this never blocks submission on its own
 * judgment, it only tidies the input's display text when it recognizes
 * one of the accepted shapes.
 *
 * Accepts, case-insensitively: "9:35am", "9:35 am", "09:35" (24h),
 * and bare digits typed with no punctuation ("935" -> 9:35, "1730" ->
 * 17:30, "9" -> 9:00) — the same four example forms
 * .claude/rules/forms.md documents for this component. Anything else is
 * left exactly as typed, so the field's own required/pattern validation
 * (server-side) can reject it as a field error rather than this
 * silently guessing a zero time.
 */
export default function timeField(initialValue, presets) {
    return {
        raw: initialValue ?? '',
        open: false,
        presets,
        // The value raw held the moment this field was last focused —
        // see filtered() below for why.
        valueAtFocus: initialValue ?? '',

        get filtered() {
            const q = this.raw.trim().toLowerCase();

            // Browsing (nothing typed since this focus) always shows
            // the full preset list, even when the field already holds
            // a value — filtering it down to just the one preset
            // matching the current value (the naive version of this)
            // makes clicking a filled field look broken: a dropdown
            // with a single option in it reads as "there's nothing
            // else to pick", not "here's a full list, pick a
            // different time". Filtering only kicks in once the raw
            // text actually diverges from what it was at focus time —
            // i.e. once the user has genuinely typed something.
            if (q === '' || this.raw === this.valueAtFocus) {
                return this.presets;
            }

            return this.presets.filter((p) => p.toLowerCase().includes(q));
        },

        select(preset) {
            this.raw = preset;
            this.open = false;
        },

        /**
         * Opens the list and records the field's value as of this
         * focus — see filtered() above. The Blade side pairs this with
         * $event.target.select() (selecting the input's own text on
         * focus, not something this JS object does): a filled field
         * behaves like "type to replace the whole value" rather than
         * "type to insert into the middle of it", the more intuitive
         * of the two once a value's already there.
         */
        focus() {
            this.valueAtFocus = this.raw;
            this.open = true;
        },

        normalize() {
            const parsed = parseLenientTime(this.raw);

            if (parsed !== null) {
                this.raw = formatParts(parsed);
            }
        },
    };
}

/**
 * Exported (not just used internally) so any other Alpine component
 * that needs to make sense of an x-time-field's raw text value can
 * parse it the same lenient way this field itself does, rather than
 * re-deriving it. No consumer outside this file uses it today (Employee's
 * schedule editor used to, for a client-side live-hours preview over a
 * fully Alpine-templated grid — Phase 5 rebuilt that grid as plain
 * server-rendered x-time-field cells with server-computed totals, which
 * needs no client-side time parsing of its own).
 *
 * @returns {{hour: number, minute: number} | null}
 */
export function parseLenientTime(input) {
    const trimmed = input.trim();

    if (trimmed === '') {
        return null;
    }

    // The optional ":SS" group matters beyond a typed "9:35:00" — it's
    // what makes this parser accept the canonical 'H:i:s' string the
    // server itself stores and echoes straight back into this field
    // (e.g. an existing shift's starts_at/ends_at loaded into the
    // editor) without that round-trip ever needing special-casing.
    const withColon = trimmed.match(/^(\d{1,2}):(\d{2})(?::\d{2})?\s*(am|pm)?$/i);

    if (withColon) {
        return toParts(parseInt(withColon[1], 10), parseInt(withColon[2], 10), withColon[3]);
    }

    const bareDigits = trimmed.match(/^(\d{1,4})\s*(am|pm)?$/i);

    if (bareDigits) {
        const digits = bareDigits[1];
        const hour = digits.length <= 2 ? parseInt(digits, 10) : parseInt(digits.slice(0, digits.length - 2), 10);
        const minute = digits.length <= 2 ? 0 : parseInt(digits.slice(-2), 10);

        return toParts(hour, minute, bareDigits[2]);
    }

    return null;
}

function toParts(hour, minute, ampm) {
    if (Number.isNaN(hour) || Number.isNaN(minute) || minute > 59) {
        return null;
    }

    let h = hour;
    const suffix = ampm?.toLowerCase();

    if (suffix === 'pm' && h < 12) {
        h += 12;
    } else if (suffix === 'am' && h === 12) {
        h = 0;
    }

    if (h > 23) {
        return null;
    }

    return { hour: h, minute };
}

function formatParts({ hour, minute }) {
    const h12 = hour % 12 === 0 ? 12 : hour % 12;
    const ampm = hour < 12 ? 'am' : 'pm';

    return `${h12}:${String(minute).padStart(2, '0')}${ampm}`;
}
