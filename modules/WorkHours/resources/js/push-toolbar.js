/**
 * Backs <x-work-hours::push-toolbar> — the schedule page's checkbox
 * selection, preview-then-confirm push flow. Selection state is a
 * plain object keyed "{userId}:{date}", not a Set — Alpine's reactivity
 * proxies plain-object property access fine for a dynamically-keyed
 * lookup, and this shape round-trips directly into the pairs() array
 * the preview/apply endpoints expect.
 *
 * Day-header/employee-row "select all" checkboxes don't get a list of
 * their own cells passed down from Blade — they query the DOM
 * (data-wh-cell/data-wh-user/data-wh-date) instead, so cell-checkbox.
 * blade.php stays a self-contained partial with no need to also know
 * its row/column siblings.
 */
export default function workHoursPushToolbar({ scheduleId, previewUrl, applyUrl, canOverride, csrfToken }) {
    return {
        scheduleId,
        canOverride,
        selected: {},
        count: 0,
        loading: false,
        error: null,
        plan: [],
        overrideAdjusted: false,
        resultSummary: null,

        key(userId, date) {
            return `${userId}:${date}`;
        },

        isSelected(userId, date) {
            return Boolean(this.selected[this.key(userId, date)]);
        },

        toggle(userId, date) {
            const key = this.key(userId, date);

            if (this.selected[key]) {
                delete this.selected[key];
            } else {
                this.selected[key] = true;
            }

            this.recount();
        },

        toggleDay(date) {
            const cells = document.querySelectorAll(`[data-wh-cell][data-wh-date="${date}"]`);
            const allSelected = Array.from(cells).every((el) => this.selected[this.key(el.dataset.whUser, date)]);

            cells.forEach((el) => {
                const key = this.key(el.dataset.whUser, date);

                if (allSelected) {
                    delete this.selected[key];
                } else {
                    this.selected[key] = true;
                }
            });

            this.recount();
        },

        toggleEmployee(userId) {
            const cells = document.querySelectorAll(`[data-wh-cell][data-wh-user="${userId}"]`);
            const allSelected = Array.from(cells).every((el) => this.selected[this.key(userId, el.dataset.whDate)]);

            cells.forEach((el) => {
                const key = this.key(userId, el.dataset.whDate);

                if (allSelected) {
                    delete this.selected[key];
                } else {
                    this.selected[key] = true;
                }
            });

            this.recount();
        },

        recount() {
            this.count = Object.keys(this.selected).length;
        },

        pairs() {
            return Object.keys(this.selected).map((key) => {
                const separator = key.indexOf(':');

                return {
                    user_id: parseInt(key.slice(0, separator), 10),
                    date: key.slice(separator + 1),
                };
            });
        },

        groupedPlan(outcome) {
            return this.plan.filter((entry) => entry.outcome === outcome);
        },

        async post(url, body) {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(body),
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.message || 'Something went wrong.');
            }

            return data;
        },

        async openConfirm() {
            this.loading = true;
            this.error = null;
            this.resultSummary = null;
            this.overrideAdjusted = false;

            try {
                const data = await this.post(previewUrl, { schedule_id: scheduleId, pairs: this.pairs() });
                this.plan = data.plan;
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        },

        async confirmPush() {
            this.loading = true;
            this.error = null;

            try {
                const data = await this.post(applyUrl, {
                    schedule_id: scheduleId,
                    pairs: this.pairs(),
                    override_adjusted: this.overrideAdjusted,
                });
                this.resultSummary = data.summary;
                // The pushed/adjusted marker dots and the read-only shift
                // cells' checkbox state both live in server-rendered
                // markup — reload once the result is visible so they
                // reflect what was just written, rather than teaching
                // this component to patch that state in client-side.
                setTimeout(() => window.location.reload(), 1500);
            } catch (e) {
                this.error = e.message;
            } finally {
                this.loading = false;
            }
        },
    };
}
