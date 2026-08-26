/**
 * The schedule editor's Alpine state. Phase 5 rebuilt the grid itself
 * as plain server-rendered <x-form.time-field> cells — every active
 * employee is a row and every day is a real Start/End field pair from
 * the moment the page loads (see edit.blade.php's own docblock and
 * ScheduleController::buildEditableGrid()), so there's no more
 * client-side shift array, no add/edit/remove state, and no live-hours
 * preview to keep in sync with it — each row's/day's/the grand total
 * is a plain number the server already computed. The one thing left
 * that's genuinely client-side is bringing today's column into view on
 * load, since which column that is isn't known until the page renders.
 */
export default function scheduleGrid() {
    return {
        /**
         * Scrolls the frozen-column table so today's day column is the
         * first one visible past the frozen employee column. A no-op on
         * any week that doesn't include today — the [data-today]
         * attribute (set server-side on that one <th>, if any) simply
         * never matches.
         */
        scrollToToday(container) {
            if (!container) {
                return;
            }

            const headerCells = container.querySelectorAll('thead th');
            const frozenColumnWidth = headerCells[0]?.offsetWidth ?? 0;
            const targetCell = container.querySelector('thead th[data-today]');

            if (targetCell) {
                container.scrollLeft = targetCell.offsetLeft - frozenColumnWidth;
            }
        },
    };
}
