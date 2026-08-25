/**
 * x-form.repeater's Alpine state — an add/remove-row list. Two shapes:
 *
 * - Scalar rows (fields === null, the default): a flat array of plain
 *   values (shift numbers today). Rows are rendered entirely
 *   client-side (x-for), never individually Blade-rendered, so a per-row
 *   validation error isn't pinned to a specific row — the component
 *   shows every {name}/{name}.* error as one list below the rows
 *   instead.
 * - Object rows (fields is an array of field names, e.g.
 *   ['ticket_number', 'volume_ml']): each row is a plain object keyed by
 *   those names plus an `id` (blank for a new row, an existing record's
 *   id when editing) that round-trips as a hidden input rather than a
 *   visible field. FuelVolume's Added Fuel delivery repeater is the
 *   first user of this shape.
 *
 * `initial` seeds the starting rows — callers pass old($name, $initial)
 * so a validation failure repopulates the whole array, not just its
 * count.
 */
export default function repeater(initial, { min = 1, name = null, fields = null } = {}) {
    const isObjectRows = Array.isArray(fields);

    const blankRow = () => {
        if (!isObjectRows) {
            return '';
        }

        const row = { id: '' };
        fields.forEach((field) => {
            row[field] = '';
        });

        return row;
    };

    const normalizeRow = (row) => {
        if (!isObjectRows) {
            return String(row ?? '');
        }

        const normalized = { id: row?.id ?? '' };
        fields.forEach((field) => {
            normalized[field] = row?.[field] ?? '';
        });

        return normalized;
    };

    const seed = Array.isArray(initial) ? initial.map(normalizeRow) : [];

    while (seed.length < min) {
        seed.push(blankRow());
    }

    return {
        rows: seed,
        min,

        init() {
            // Same reasoning as decimal-input.js's decimal-input-change:
            // a page that wants a live "N rows" label elsewhere on the
            // page (Daily Data's derived shift count, e.g.) can't reach
            // into this isolated Alpine scope directly.
            if (name) {
                this.$watch('rows.length', (count) => {
                    this.$dispatch('repeater-change', { name, count });
                });
                this.$dispatch('repeater-change', { name, count: this.rows.length });
            }
        },

        add() {
            this.rows.push(blankRow());
        },

        remove(index) {
            if (this.rows.length <= this.min) {
                return;
            }

            this.rows.splice(index, 1);
        },
    };
}
