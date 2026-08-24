/**
 * x-form.repeater's Alpine state — an add/remove-row list of plain
 * scalar values (shift numbers today; a future itemized safedrop-amount
 * list is a view change only, see docs/modules/daily-data.md). Rows are
 * rendered entirely client-side (x-for), never individually
 * Blade-rendered, so a per-row validation error isn't pinned to a
 * specific row — the component shows every {name}/{name}.* error as one
 * list below the rows instead. `initial` seeds the starting rows —
 * callers pass old($name, $initial) so a validation failure repopulates
 * the whole array, not just its count.
 */
export default function repeater(initial, { min = 1, name = null } = {}) {
    const seed = Array.isArray(initial) ? initial.map((value) => String(value ?? '')) : [];

    while (seed.length < min) {
        seed.push('');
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
            this.rows.push('');
        },

        remove(index) {
            if (this.rows.length <= this.min) {
                return;
            }

            this.rows.splice(index, 1);
        },
    };
}
