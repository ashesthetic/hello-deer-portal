{{--
    Shared by create.blade.php and edit.blade.php. $dailyEntry is null on
    create. $categorySections comes from DailyEntryController::
    categorySections() — every live department grouped by its current
    section, sales_cents/gst_cents pre-filled from $dailyEntry's own rows
    where one exists.

    One root Alpine scope (dailyEntryForm, modules/Entry/resources/js/
    daily-entry-form.js) spans every panel below so Total GST, Loyalty
    Total, the Section Sales panel, and the Reconciliation panel can all
    compute live from whatever's been typed so far — see that file's own
    docblock for why event-listening (decimal-input-change,
    repeater-change, native input) is the mechanism rather than a shared
    x-model, and .claude/rules/forms.md for both custom events.
--}}
@php
    $categoryIndex = 0;
    $categorySectionsIndexed = collect($categorySections)->map(function (array $group) use (&$categoryIndex): array {
        $group['departments'] = collect($group['departments'])->map(function (array $row) use (&$categoryIndex): array {
            $row['index'] = $categoryIndex++;

            return $row;
        })->all();

        return $group;
    })->all();

    $moneyFields = [
        'total_sales_cents', 'fuel_sales_cents', 'item_sales_cents', 'store_discount_cents', 'penny_rounding_cents',
        'safedrop_total_cents', 'cash_on_hand_cents', 'fuel_gst_cents', 'item_gst_cents',
        'pos_sale_cents', 'cash_sale_cents', 'loyalty_cents', 'coupon_cents', 'payouts_cents',
        'pos_payout_cents', 'lotto_payout_cents', 'cashback_payout_cents', 'uhaul_payout_cents', 'vendor_payout_cents',
        'journey_discount_cents', 'aeroplan_discount_cents',
    ];
    $countFields = ['safedrop_count', 'total_transactions', 'fuel_transactions', 'store_transactions'];

    $initialFields = [];

    foreach ($moneyFields as $field) {
        $initialFields[$field] = old($field, $dailyEntry?->{$field}?->toDecimalString() ?? '0');
    }

    foreach ($countFields as $field) {
        $initialFields[$field] = (string) old($field, $dailyEntry?->{$field} ?? 0);
    }

    foreach (\Modules\Entry\Enums\Terminal::cases() as $terminal) {
        $cardTransaction = $dailyEntry?->cardTransactions->firstWhere('terminal', $terminal);

        foreach (\Modules\Entry\Enums\CardBrand::cases() as $brand) {
            $column = $brand->column();
            $key = "card_transactions[{$terminal->value}][{$column}]";
            $initialFields[$key] = old("card_transactions.{$terminal->value}.{$column}", $cardTransaction?->{$column}?->toDecimalString() ?? '0');
        }
    }

    foreach (\Modules\Entry\Enums\FuelGrade::cases() as $grade) {
        $fuelSale = $dailyEntry?->fuelSales->firstWhere('grade', $grade);
        $volumeKey = "fuel_sales[{$grade->value}][volume_thousandths]";
        $saleKey = "fuel_sales[{$grade->value}][sale_cents]";
        $initialFields[$volumeKey] = old("fuel_sales.{$grade->value}.volume_thousandths", $fuelSale?->volume_thousandths?->toLitres() ?? '0');
        $initialFields[$saleKey] = old("fuel_sales.{$grade->value}.sale_cents", $fuelSale?->sale_cents?->toDecimalString() ?? '0');
    }

    $categoryMetaForJs = [];

    foreach ($categorySectionsIndexed as $group) {
        $sectionId = $group['section']?->id;

        foreach ($group['departments'] as $row) {
            $salesKey = "category_sales[{$row['index']}][sales_cents]";
            $gstKey = "category_sales[{$row['index']}][gst_cents]";
            $itemCountKey = "category_sales[{$row['index']}][item_count]";
            $initialFields[$salesKey] = old("category_sales.{$row['index']}.sales_cents", $row['sales_cents']?->toDecimalString() ?? '0');
            $initialFields[$gstKey] = old("category_sales.{$row['index']}.gst_cents", $row['gst_cents']?->toDecimalString() ?? '0');
            $initialFields[$itemCountKey] = old("category_sales.{$row['index']}.item_count", (string) ($row['item_count'] ?? 0));
            $categoryMetaForJs[] = ['index' => $row['index'], 'sectionId' => $sectionId];
        }
    }
@endphp
<div
    x-data="dailyEntryForm({
        initialFields: @js($initialFields),
        categoryMeta: @js($categoryMetaForJs),
        toleranceCents: {{ (int) config('entry.daily_data.tolerance_cents', 0) }},
    })"
    @input="onNativeInput($event)"
    @decimal-input-change="onDecimalChange($event)"
    @repeater-change="onRepeaterChange($event)"
>
    <form method="POST" action="{{ $dailyEntry ? route('entry.daily-data.update', $dailyEntry) : route('entry.daily-data.store') }}" class="space-y-4">
        @csrf
        @if ($dailyEntry)
            @method('PUT')
        @endif

        @if (session('duplicate_daily_entry_id'))
            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                An entry for this business date already exists —
                <a href="{{ route('entry.daily-data.edit', session('duplicate_daily_entry_id')) }}" class="font-medium underline">edit it instead</a>.
            </div>
        @endif

        {{-- 1. Date & Shifts --}}
        <x-form.section title="Date & Shifts" :collapsible="false">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.date label="Business Date" name="business_date" :value="old('business_date', \Modules\Core\Support\AppDate::forDateInput($dailyEntry?->business_date))" required />
                <x-form.select label="Status" name="status" :options="['draft' => 'Draft', 'complete' => 'Complete']" :value="old('status', $dailyEntry?->status?->value ?? 'draft')" required />
            </div>
            <div>
                <div class="mb-1 text-sm font-medium text-gray-700">Shifts <span class="font-normal text-gray-400">(<span x-text="shiftCount"></span> entered)</span></div>
                <x-form.repeater name="shifts" :initial="$dailyEntry?->shifts->pluck('shift_number')->all() ?? []" :min="1" add-label="Add shift" />
            </div>
        </x-form.section>

        {{-- 2. Sale --}}
        <x-form.section title="Sale" :collapsible="false">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.money label="Total Sales" name="total_sales_cents" :value="$dailyEntry?->total_sales_cents?->toDecimalString()" />
                <x-form.money label="Fuel Sales" name="fuel_sales_cents" :value="$dailyEntry?->fuel_sales_cents?->toDecimalString()" />
                <x-form.money label="Item Sales" name="item_sales_cents" :value="$dailyEntry?->item_sales_cents?->toDecimalString()" />
                <x-form.money label="Store Discount" name="store_discount_cents" allow-negative :value="$dailyEntry?->store_discount_cents?->toDecimalString()" />
                <x-form.money label="Penny Rounding" name="penny_rounding_cents" allow-negative :value="$dailyEntry?->penny_rounding_cents?->toDecimalString()" />
                <x-form.input label="Number of Safedrops" name="safedrop_count" inputmode="numeric" :value="$dailyEntry?->safedrop_count" />
                <x-form.money label="Safedrop Amounts (total)" name="safedrop_total_cents" :value="$dailyEntry?->safedrop_total_cents?->toDecimalString()" />
                <x-form.money label="Cash on Hand" name="cash_on_hand_cents" :value="$dailyEntry?->cash_on_hand_cents?->toDecimalString()" />
            </div>
        </x-form.section>

        {{-- 3. Fuels — one subsection per grade (Modules\Entry\Enums\
             FuelGrade), rendered from the shared _fuel-grade-fields
             partial so the four can't drift apart. Avg Price is a live
             computed display, never typed in — see that partial's own
             docblock. --}}
        <x-form.section title="Fuels" :collapsible="false">
            <div class="space-y-6">
                @foreach (\Modules\Entry\Enums\FuelGrade::cases() as $grade)
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $grade->label() }}</h3>
                        @include('entry::daily-data.partials._fuel-grade-fields', [
                            'grade' => $grade,
                            'fuelSale' => $dailyEntry?->fuelSales->firstWhere('grade', $grade),
                        ])
                    </div>
                @endforeach
            </div>
        </x-form.section>

        {{-- 4. GST --}}
        <x-form.section title="GST" :collapsible="false">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.money label="Fuel GST" name="fuel_gst_cents" :value="$dailyEntry?->fuel_gst_cents?->toDecimalString()" />
                <x-form.money label="Item GST" name="item_gst_cents" :value="$dailyEntry?->item_gst_cents?->toDecimalString()" />
                <div>
                    <div class="mb-1 block text-sm font-medium text-gray-700">Total GST</div>
                    <div class="flex min-h-11 items-center justify-end rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-right text-base tabular-nums text-gray-500">
                        <span x-text="formatCents(totalGstCents)"></span>
                    </div>
                </div>
            </div>
        </x-form.section>

        {{-- 5. Breakdown --}}
        <x-form.section title="Breakdown" :collapsible="false">
            <div class="space-y-4">
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-gray-700">Sale Breakdown</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.money label="POS Sale" name="pos_sale_cents" :value="$dailyEntry?->pos_sale_cents?->toDecimalString()" />
                        <x-form.money label="Cash Sale" name="cash_sale_cents" :value="$dailyEntry?->cash_sale_cents?->toDecimalString()" />
                        <x-form.money label="Loyalty" name="loyalty_cents" :value="$dailyEntry?->loyalty_cents?->toDecimalString()" />
                        <x-form.money label="Coupon" name="coupon_cents" :value="$dailyEntry?->coupon_cents?->toDecimalString()" />
                        <x-form.money label="Payouts" name="payouts_cents" :value="$dailyEntry?->payouts_cents?->toDecimalString()" />
                    </div>
                </div>
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-gray-700">Payout Breakdown</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-form.money label="POS Payout" name="pos_payout_cents" :value="$dailyEntry?->pos_payout_cents?->toDecimalString()" />
                        <x-form.money label="Lotto Payout" name="lotto_payout_cents" :value="$dailyEntry?->lotto_payout_cents?->toDecimalString()" />
                        <x-form.money label="Cashback Payout" name="cashback_payout_cents" :value="$dailyEntry?->cashback_payout_cents?->toDecimalString()" />
                        <x-form.money label="U-Haul Payout" name="uhaul_payout_cents" :value="$dailyEntry?->uhaul_payout_cents?->toDecimalString()" />
                        <x-form.money label="Vendor Payout" name="vendor_payout_cents" :value="$dailyEntry?->vendor_payout_cents?->toDecimalString()" />
                    </div>
                </div>
            </div>
        </x-form.section>

        {{-- 6. Card Transactions --}}
        <x-form.section title="Card Transactions" :collapsible="false">
            <div class="grid gap-6 sm:grid-cols-2">
                @foreach (\Modules\Entry\Enums\Terminal::cases() as $terminal)
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $terminal->label() }}</h3>
                        @include('entry::daily-data.partials._card-transaction-fields', [
                            'terminal' => $terminal,
                            'cardTransaction' => $dailyEntry?->cardTransactions->firstWhere('terminal', $terminal),
                        ])
                    </div>
                @endforeach
            </div>
        </x-form.section>

        {{-- 7. Transaction Summary --}}
        <x-form.section title="Transaction Summary" :collapsible="false">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-form.input label="Total Transactions" name="total_transactions" inputmode="numeric" :value="$dailyEntry?->total_transactions" />
                <x-form.input label="Fuel Transactions" name="fuel_transactions" inputmode="numeric" :value="$dailyEntry?->fuel_transactions" />
                <x-form.input label="Store Transactions" name="store_transactions" inputmode="numeric" :value="$dailyEntry?->store_transactions" />
            </div>
        </x-form.section>

        {{-- 8. Voids & Key Overrides — super_admin only, both to see and
             to submit. Hidden entirely for anyone else (never rendered
             disabled) — see .claude/rules/blade-ui.md's "hide actions,
             don't disable" and ValidatesDailyEntryFields's own comment
             on why the fields are additionally rejected server-side if
             a lower-role actor's request somehow includes them anyway. --}}
        @can('manage-daily-data-sensitive')
            <x-form.section title="Voids & Key Overrides" :collapsible="false">
                <div class="grid gap-4 sm:grid-cols-3">
                    <x-form.input label="Number of Voided Transactions" name="void_transaction_count" inputmode="numeric" :value="$dailyEntry?->void_transaction_count" />
                    <x-form.input label="Undo Key Hits" name="undo_key_hits" inputmode="numeric" :value="$dailyEntry?->undo_key_hits" />
                    <x-form.input label="Clear Key Hits" name="clear_key_hits" inputmode="numeric" :value="$dailyEntry?->clear_key_hits" />
                </div>
            </x-form.section>
        @endcan

        {{-- 9. Loyalty --}}
        <x-form.section title="Loyalty" :collapsible="false">
            <div class="grid gap-4 sm:grid-cols-3">
                <x-form.money label="Journey Discount" name="journey_discount_cents" :value="$dailyEntry?->journey_discount_cents?->toDecimalString()" />
                <x-form.money label="Aeroplan Discount" name="aeroplan_discount_cents" :value="$dailyEntry?->aeroplan_discount_cents?->toDecimalString()" />
                <div>
                    <div class="mb-1 block text-sm font-medium text-gray-700">Loyalty Total</div>
                    <div class="flex min-h-11 items-center justify-end rounded-lg border border-gray-300 bg-gray-50 px-3 py-2 text-right text-base tabular-nums text-gray-500">
                        <span x-text="formatCents(loyaltyTotalCents)"></span>
                    </div>
                </div>
            </div>
        </x-form.section>

        {{-- 10. Category Sales — an accordion: several independently-collapsible
             x-form.section panels, one per section, Unassigned last. --}}
        <div class="mt-4">
            <h2 class="mb-2 text-base font-semibold text-gray-900">Category Sales</h2>
            <div class="space-y-2">
                @foreach ($categorySectionsIndexed as $group)
                    @php
                        $sectionId = $group['section']?->id;
                        $errorFields = collect($group['departments'])->flatMap(fn (array $row) => [
                            "category_sales.{$row['index']}.sales_cents",
                            "category_sales.{$row['index']}.gst_cents",
                            "category_sales.{$row['index']}.item_count",
                        ])->all();
                        $hasError = $errors->hasAny($errorFields);
                    @endphp
                    <x-form.section :title="$group['section']?->name ?? 'Unassigned'" :open="$hasError">
                        <x-slot:summary>
                            <span x-text="formatCents(sectionSubtotalCents({{ $sectionId ?? 'null' }}, 'sales_cents'))"></span>
                        </x-slot:summary>
                        <div class="space-y-4">
                            @foreach ($group['departments'] as $row)
                                @php
                                    // Plain PHP variables, not an inline old("...{$x}...", ...)
                                    // string built with escaped quotes inside the :value="..."
                                    // attribute itself — Blade's component-tag attribute
                                    // compiler does not reliably evaluate that (confirmed: it
                                    // silently emits the raw, unevaluated expression as literal
                                    // text on the page instead of running it). See
                                    // partials/_card-transaction-fields.blade.php's own
                                    // docblock for the same fix and the bracket/dot-notation
                                    // reasoning.
                                    $salesValue = old("category_sales.{$row['index']}.sales_cents", $row['sales_cents']?->toDecimalString());
                                    $gstValue = old("category_sales.{$row['index']}.gst_cents", $row['gst_cents']?->toDecimalString());
                                    $itemCountValue = old("category_sales.{$row['index']}.item_count", $row['item_count']);
                                @endphp
                                <div class="grid grid-cols-1 gap-3 border-b border-gray-100 pb-4 last:border-b-0 last:pb-0 sm:grid-cols-3">
                                    <input type="hidden" name="category_sales[{{ $row['index'] }}][department_id]" value="{{ $row['department']->department_number }}"> {{-- check-conventions-ignore: a hidden, non-editable id carrying which department this row is — not a user-facing field needing x-form.*'s label/error/old wiring. --}}
                                    <div class="col-span-full text-sm font-medium text-gray-700">{{ $row['department']->description }}</div>
                                    <x-form.money label="Sales" name="category_sales[{{ $row['index'] }}][sales_cents]" :value="$salesValue" />
                                    <x-form.money label="GST" name="category_sales[{{ $row['index'] }}][gst_cents]" :value="$gstValue" />
                                    <x-form.input label="# Items Sold" name="category_sales[{{ $row['index'] }}][item_count]" inputmode="numeric" :value="$itemCountValue" />
                                </div>
                            @endforeach
                        </div>
                    </x-form.section>
                @endforeach
            </div>
        </div>

        {{-- 11. Section Sales — read-only, live from the category inputs above.
             Includes Unassigned: displayed here same as the accordion, never
             persisted as its own daily_entry_section_totals row. --}}
        <x-form.section title="Section Sales" :collapsible="false">
            <div class="divide-y divide-gray-100">
                @foreach ($categorySectionsIndexed as $group)
                    @php $sectionId = $group['section']?->id; @endphp
                    <div class="flex items-center justify-between py-2 text-sm">
                        <span class="text-gray-700">{{ $group['section']?->name ?? 'Unassigned' }}</span>
                        <span class="tabular-nums text-gray-900" x-text="formatCents(sectionSubtotalCents({{ $sectionId ?? 'null' }}, 'sales_cents'))"></span>
                    </div>
                @endforeach
            </div>
        </x-form.section>

        {{-- 12. Notes --}}
        <x-form.section title="Notes" :collapsible="false">
            <x-form.textarea label="Notes" name="notes" :value="$dailyEntry?->notes" :rows="4" />
        </x-form.section>

        {{-- 13. Reconciliation — collapsible everywhere, sticky on desktop.
             Amber only, never red; never disables the submit button. --}}
        <div class="lg:sticky lg:top-6">
            <x-form.section title="Reconciliation" :open="true">
                <ul class="space-y-2">
                    <template x-for="(check, idx) in reconciliationChecks" :key="idx">
                        <li class="flex items-center justify-between gap-3 text-sm" :class="check.balanced ? 'text-gray-600' : 'text-amber-700'">
                            <span x-text="check.label"></span>
                            <span class="shrink-0 tabular-nums" x-text="check.unit === 'count' ? check.variance : formatCents(check.variance)"></span>
                        </li>
                    </template>
                </ul>
            </x-form.section>
        </div>

        <x-form.actions cancel-href="{{ route('entry.daily-data.index') }}" />
    </form>
</div>
