/**
 * x-form.multiselect's Alpine state. Registered via Alpine.data() rather
 * than an inline x-data — the one component in the app whose logic
 * (search filter + keyboard nav + open/close + selection toggling)
 * outgrew inlining, unlike every other existing component (see
 * .claude/rules/blade-ui.md's x-data note; audit-history.blade.php is
 * the next-largest inline block and even that stays inline).
 *
 * options: [{ value: string, label: string }, ...]
 * initialSelected: string[]
 */
export default function formMultiselect(options, initialSelected) {
    return {
        options,
        selected: initialSelected,
        query: '',
        open: false,
        activeIndex: -1,

        get filtered() {
            const q = this.query.trim().toLowerCase();

            return q === '' ? this.options : this.options.filter((o) => o.label.toLowerCase().includes(q));
        },

        isSelected(value) {
            return this.selected.includes(value);
        },

        toggle(value) {
            if (value === undefined || value === null) {
                return;
            }

            this.selected = this.isSelected(value)
                ? this.selected.filter((v) => v !== value)
                : [...this.selected, value];
        },

        remove(value) {
            this.selected = this.selected.filter((v) => v !== value);
        },

        selectAll() {
            this.selected = this.options.map((o) => o.value);
        },

        clearAll() {
            this.selected = [];
        },

        labelFor(value) {
            return this.options.find((o) => o.value === value)?.label ?? value;
        },

        openPanel() {
            this.open = true;
            this.activeIndex = -1;
            this.query = '';
        },

        moveActive(delta) {
            const max = this.filtered.length - 1;

            if (max < 0) {
                this.activeIndex = -1;

                return;
            }

            this.activeIndex = Math.min(Math.max(this.activeIndex + delta, 0), max);
        },

        selectActive() {
            const option = this.filtered[this.activeIndex];

            if (option) {
                this.toggle(option.value);
            }
        },
    };
}
