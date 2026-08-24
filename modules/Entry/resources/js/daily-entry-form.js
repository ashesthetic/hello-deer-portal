/**
 * Daily Data's create/edit form — one Alpine scope spanning every panel
 * so Total GST, Loyalty Total, per-section Category Sales subtotals, and
 * the Reconciliation panel can all compute live from whatever the user
 * has typed so far. Every x-form.money field and x-form.repeater is its
 * own isolated Alpine scope internally, so this listens for their
 * bubbling `decimal-input-change`/`repeater-change` events (see
 * modules/Core/resources/js/decimal-input.js and repeater.js) rather
 * than reaching into that state directly; a plain field (a transaction
 * count, e.g.) is read via ordinary native `input` event bubbling.
 *
 * Mirrors Modules\Entry\Services\DailyEntryReconciler's 9 checks
 * exactly, in JS, for this live client-side preview — the same kind of
 * intentional, accepted PHP/JS duplication resources/js/datetime.js
 * already carries for AppDate (see that file's own docblock: keep both
 * in sync by hand if either changes). Server-side recalculation on save
 * is authoritative regardless — this is a preview only, and never blocks
 * the submit button either way.
 *
 * Also computes each Fuels subsection's live Avg Price (sale / quantity)
 * — the one derived-and-displayed-but-never-submitted value in this
 * form that isn't a reconciliation check at all, just a per-row
 * convenience the cashier sees while typing. See DailyEntryFuelSale::
 * avg_price on the PHP side for the authoritative version (rendered on
 * the show page) and the identical x10_000 scaling this mirrors.
 */

const CARD_BRAND_COLUMNS = [
    'visa_cents',
    'mastercard_cents',
    'amex_cents',
    'commercial_cents',
    'up_credit_cents',
    'discover_cents',
    'interac_debit_cents',
];

const PAYOUT_COLUMNS = ['pos_payout_cents', 'lotto_payout_cents', 'cashback_payout_cents', 'uhaul_payout_cents', 'vendor_payout_cents'];

const FUEL_GRADES = ['regular', 'midgrade', 'premium', 'diesel'];

function centsFromDecimalString(value) {
    const n = parseFloat(value);

    return Number.isFinite(n) ? Math.round(n * 100) : 0;
}

function litresFromDecimalString(value) {
    const n = parseFloat(value);

    return Number.isFinite(n) ? Math.round(n * 1_000) : 0;
}

function intFromString(value) {
    const n = parseInt(value, 10);

    return Number.isFinite(n) ? n : 0;
}

/**
 * @param {{ initialFields?: Object<string, string>, categoryMeta?: Array<{index: number, sectionId: string|null}>, toleranceCents?: number }} config
 */
export default function dailyEntryForm({ initialFields = {}, categoryMeta = [], toleranceCents = 0 } = {}) {
    return {
        fields: { ...initialFields },
        categoryMeta,
        toleranceCents,
        shiftCount: 0,

        onNativeInput(event) {
            const { name, value } = event.target;

            if (name) {
                this.fields[name] = value;
            }
        },

        onDecimalChange(event) {
            this.fields[event.detail.name] = event.detail.value;
        },

        onRepeaterChange(event) {
            if (event.detail.name === 'shifts') {
                this.shiftCount = event.detail.count;
            }
        },

        cents(name) {
            return centsFromDecimalString(this.fields[name] ?? '0');
        },

        count(name) {
            return intFromString(this.fields[name] ?? '0');
        },

        litres(name) {
            return litresFromDecimalString(this.fields[name] ?? '0');
        },

        /**
         * price_thousandths = sale_cents x 10_000 / volume_thousandths,
         * half-up rounded — the exact scaling DailyEntryFuelSale::
         * avg_price uses on the PHP side. null (rendered as "—") when
         * volume is zero, never a division by zero.
         */
        avgPriceThousandthsFor(grade) {
            const volumeThousandths = this.litres(`fuel_sales[${grade}][volume_thousandths]`);

            if (volumeThousandths === 0) {
                return null;
            }

            const saleCents = this.cents(`fuel_sales[${grade}][sale_cents]`);

            return Math.round((saleCents * 10_000) / volumeThousandths);
        },

        formatFuelPrice(priceThousandths) {
            return priceThousandths === null ? '—' : `$${(priceThousandths / 1_000).toFixed(3)}/L`;
        },

        fuelSalesTotalCents() {
            return FUEL_GRADES.reduce((sum, grade) => sum + this.cents(`fuel_sales[${grade}][sale_cents]`), 0);
        },

        get totalGstCents() {
            return this.cents('fuel_gst_cents') + this.cents('item_gst_cents');
        },

        get loyaltyTotalCents() {
            return this.cents('journey_discount_cents') + this.cents('aeroplan_discount_cents');
        },

        categoryRowsFor(sectionId) {
            return this.categoryMeta.filter((row) => row.sectionId === sectionId);
        },

        sectionSubtotalCents(sectionId, key) {
            return this.categoryRowsFor(sectionId).reduce((sum, row) => sum + this.cents(`category_sales[${row.index}][${key}]`), 0);
        },

        categorySalesTotalCents() {
            return this.categoryMeta.reduce((sum, row) => sum + this.cents(`category_sales[${row.index}][sales_cents]`), 0);
        },

        categoryGstTotalCents() {
            return this.categoryMeta.reduce((sum, row) => sum + this.cents(`category_sales[${row.index}][gst_cents]`), 0);
        },

        payoutBreakdownCents() {
            return PAYOUT_COLUMNS.reduce((sum, key) => sum + this.cents(key), 0);
        },

        cardTotalsCents() {
            return ['pos', 'afd'].reduce(
                (sum, terminal) => sum
                    + CARD_BRAND_COLUMNS.reduce((brandSum, column) => brandSum + this.cents(`card_transactions[${terminal}][${column}]`), 0),
                0,
            );
        },

        formatCents(cents) {
            return (cents / 100).toLocaleString('en-CA', { style: 'currency', currency: 'CAD' });
        },

        get reconciliationChecks() {
            const raw = [
                {
                    label: 'Fuel Sales + Item Sales vs Total Sales',
                    actual: this.cents('fuel_sales_cents') + this.cents('item_sales_cents'),
                    expected: this.cents('total_sales_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Fuel Grade Sales vs Fuel Sales',
                    actual: this.fuelSalesTotalCents(),
                    expected: this.cents('fuel_sales_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Sale Breakdown vs Total Sales',
                    actual: this.cents('pos_sale_cents') + this.cents('cash_sale_cents') + this.cents('loyalty_cents')
                        + this.cents('coupon_cents') - this.cents('payouts_cents'),
                    expected: this.cents('total_sales_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Payout Breakdown vs Payouts',
                    actual: this.payoutBreakdownCents(),
                    expected: this.cents('payouts_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Category Sales vs Item Sales',
                    actual: this.categorySalesTotalCents(),
                    expected: this.cents('item_sales_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Category GST vs Item GST',
                    actual: this.categoryGstTotalCents(),
                    expected: this.cents('item_gst_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Fuel + Store Transactions vs Total Transactions',
                    actual: this.count('fuel_transactions') + this.count('store_transactions'),
                    expected: this.count('total_transactions'),
                    unit: 'count',
                },
                {
                    label: 'Card Totals vs POS Sale',
                    actual: this.cardTotalsCents(),
                    expected: this.cents('pos_sale_cents'),
                    unit: 'cents',
                },
                {
                    label: 'Loyalty Breakdown vs Loyalty Total',
                    actual: this.cents('journey_discount_cents') + this.cents('aeroplan_discount_cents'),
                    expected: this.loyaltyTotalCents,
                    unit: 'cents',
                },
            ];

            return raw.map((check) => {
                const variance = check.actual - check.expected;
                const tolerance = check.unit === 'count' ? 0 : this.toleranceCents;

                return { ...check, variance, balanced: Math.abs(variance) <= tolerance };
            });
        },
    };
}
