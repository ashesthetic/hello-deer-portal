@php
    $reconciliationChecks = app(\Modules\Entry\Services\DailyEntryReconciler::class)->check($dailyEntry);
@endphp
<x-layouts.app title="Daily Entry">
    <x-page-header :title="$dailyEntry->business_date->dateMedium()" subtitle="Daily till/shift entry">
        <x-slot:actions>
            @if (! $dailyEntry->trashed())
                <x-button href="{{ route('entry.daily-data.edit', $dailyEntry) }}" variant="secondary">Edit</x-button>
            @endif
            <x-button href="{{ route('entry.daily-data.index') }}" variant="secondary">Back to list</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mb-4 flex flex-wrap items-center gap-3">
        <x-status-badge :status="$dailyEntry->status" />
        <x-deleted-badge :record="$dailyEntry" />
        @if ($dailyEntry->variance_cents->isZero())
            <span class="inline-flex items-center rounded-full bg-green-50 px-2.5 py-0.5 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/20">Balanced</span>
        @else
            <span class="inline-flex items-center rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-inset ring-amber-600/20">Unbalanced ({{ $dailyEntry->variance_cents->format() }})</span>
        @endif
    </div>

    <div class="space-y-4">
        <x-form.section title="Date & Shifts" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Shifts</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->shifts->pluck('shift_number')->implode(', ') ?: '—' }}</dd>
                </div>
            </dl>
        </x-form.section>

        <x-form.section title="Sale" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                @foreach ([
                    'Total Sales' => $dailyEntry->total_sales_cents,
                    'Fuel Sales' => $dailyEntry->fuel_sales_cents,
                    'Item Sales' => $dailyEntry->item_sales_cents,
                    'Store Discount' => $dailyEntry->store_discount_cents,
                    'Penny Rounding' => $dailyEntry->penny_rounding_cents,
                    'Number of Safedrops' => $dailyEntry->safedrop_count,
                    'Safedrop Amounts' => $dailyEntry->safedrop_total_cents,
                    'Cash on Hand' => $dailyEntry->cash_on_hand_cents,
                ] as $label => $value)
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</dt>
                        <dd class="text-gray-900">{{ $value instanceof \Modules\Core\ValueObjects\Money ? $value->format() : $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-form.section>

        {{-- Fuels — one subsection per grade (Modules\Entry\Enums\FuelGrade).
             Avg Price is DailyEntryFuelSale::avg_price, an accessor, never
             a stored column — see that model's own docblock. --}}
        <x-form.section title="Fuels" :collapsible="false">
            <div class="space-y-4">
                @foreach (\Modules\Entry\Enums\FuelGrade::cases() as $grade)
                    @php $fuelSale = $dailyEntry->fuelSales->firstWhere('grade', $grade); @endphp
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $grade->label() }}</h3>
                        <dl class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Quantity</dt>
                                <dd class="text-gray-900">{{ $fuelSale?->volume_thousandths?->format() ?? '0.000 L' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Sale</dt>
                                <dd class="text-gray-900">{{ $fuelSale?->sale_cents?->format() ?? '$0.00' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Avg Price</dt>
                                <dd class="text-gray-900">{{ $fuelSale?->avg_price?->format() ?? '—' }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>
        </x-form.section>

        <x-form.section title="GST" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Fuel GST</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->fuel_gst_cents->format() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Item GST</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->item_gst_cents->format() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Total GST</dt>
                    <dd class="font-medium text-gray-900">{{ $dailyEntry->total_gst_cents->format() }}</dd>
                </div>
            </dl>
        </x-form.section>

        <x-form.section title="Breakdown" :collapsible="false">
            <div class="space-y-4">
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-gray-700">Sale Breakdown</h3>
                    <dl class="grid gap-4 sm:grid-cols-2 md:grid-cols-5">
                        @foreach ([
                            'POS Sale' => $dailyEntry->pos_sale_cents,
                            'Cash Sale' => $dailyEntry->cash_sale_cents,
                            'Loyalty' => $dailyEntry->loyalty_cents,
                            'Coupon' => $dailyEntry->coupon_cents,
                            'Payouts' => $dailyEntry->payouts_cents,
                        ] as $label => $value)
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</dt>
                                <dd class="text-gray-900">{{ $value->format() }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
                <div>
                    <h3 class="mb-2 text-sm font-semibold text-gray-700">Payout Breakdown</h3>
                    <dl class="grid gap-4 sm:grid-cols-2 md:grid-cols-5">
                        @foreach ([
                            'POS Payout' => $dailyEntry->pos_payout_cents,
                            'Lotto Payout' => $dailyEntry->lotto_payout_cents,
                            'Cashback Payout' => $dailyEntry->cashback_payout_cents,
                            'U-Haul Payout' => $dailyEntry->uhaul_payout_cents,
                            'Vendor Payout' => $dailyEntry->vendor_payout_cents,
                        ] as $label => $value)
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $label }}</dt>
                                <dd class="text-gray-900">{{ $value->format() }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </div>
            </div>
        </x-form.section>

        <x-form.section title="Card Transactions" :collapsible="false">
            <div class="grid gap-6 sm:grid-cols-2">
                @foreach (\Modules\Entry\Enums\Terminal::cases() as $terminal)
                    @php $cardTransaction = $dailyEntry->cardTransactions->firstWhere('terminal', $terminal); @endphp
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $terminal->label() }}</h3>
                        <dl class="grid grid-cols-2 gap-3">
                            @foreach (\Modules\Entry\Enums\CardBrand::cases() as $brand)
                                @php $column = $brand->column(); @endphp
                                <div>
                                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $brand->label() }}</dt>
                                    <dd class="text-gray-900">{{ $cardTransaction?->{$column}?->format() ?? '$0.00' }}</dd>
                                </div>
                            @endforeach
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Debit Count</dt>
                                <dd class="text-gray-900">{{ $cardTransaction?->debit_transaction_count ?? 0 }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Credit Count</dt>
                                <dd class="text-gray-900">{{ $cardTransaction?->credit_transaction_count ?? 0 }}</dd>
                            </div>
                        </dl>
                    </div>
                @endforeach
            </div>
        </x-form.section>

        <x-form.section title="Transaction Summary" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Transactions</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->total_transactions }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Fuel Transactions</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->fuel_transactions }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Store Transactions</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->store_transactions }}</dd>
                </div>
            </dl>
        </x-form.section>

        {{-- Voids & Key Overrides — super_admin only. Hidden entirely for
             anyone else, same as the create/edit form's own @can-gated
             section (see that partial's own comment). --}}
        @can('view-daily-data-sensitive')
            <x-form.section title="Voids & Key Overrides" :collapsible="false">
                <dl class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Number of Voided Transactions</dt>
                        <dd class="text-gray-900">{{ $dailyEntry->void_transaction_count }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Undo Key Hits</dt>
                        <dd class="text-gray-900">{{ $dailyEntry->undo_key_hits }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Clear Key Hits</dt>
                        <dd class="text-gray-900">{{ $dailyEntry->clear_key_hits }}</dd>
                    </div>
                </dl>
            </x-form.section>
        @endcan

        <x-form.section title="Loyalty" :collapsible="false">
            <dl class="grid gap-4 sm:grid-cols-3">
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Journey Discount</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->journey_discount_cents->format() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Aeroplan Discount</dt>
                    <dd class="text-gray-900">{{ $dailyEntry->aeroplan_discount_cents->format() }}</dd>
                </div>
                <div>
                    <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">Loyalty Total</dt>
                    <dd class="font-medium text-gray-900">{{ $dailyEntry->loyalty_total_cents->format() }}</dd>
                </div>
            </dl>
        </x-form.section>

        {{-- Category Sales — grouped by the FROZEN section_id_snapshot/
             section_name_snapshot on each row, never live section_department
             membership. See DailyEntryController::snapshotCategorySections()'s
             own docblock. --}}
        <x-form.section title="Category Sales" :collapsible="false">
            <div class="space-y-4">
                @forelse ($snapshotCategorySections as $group)
                    <div>
                        <h3 class="mb-2 text-sm font-semibold text-gray-700">{{ $group['sectionName'] }}</h3>
                        <dl class="divide-y divide-gray-100">
                            @foreach ($group['rows'] as $row)
                                <div class="flex items-center justify-between gap-3 py-1.5 text-sm">
                                    <dt class="text-gray-700">
                                        {{ $row->department_name_snapshot !== '' ? $row->department_name_snapshot : "Unknown category (#{$row->department_id})" }}
                                    </dt>
                                    <dd class="tabular-nums text-gray-900">{{ $row->sales_cents->format() }} <span class="text-gray-400">/</span> {{ $row->gst_cents->format() }} GST <span class="text-gray-400">/</span> {{ $row->item_count }} items</dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No category sales recorded.</p>
                @endforelse
            </div>
        </x-form.section>

        {{-- Section Sales — the persisted daily_entry_section_totals rows
             themselves, not recomputed — materialised at save time. --}}
        <x-form.section title="Section Sales" :collapsible="false">
            <dl class="divide-y divide-gray-100">
                @forelse ($dailyEntry->sectionTotals as $sectionTotal)
                    <div class="flex items-center justify-between py-2 text-sm">
                        <dt class="text-gray-700">{{ $sectionTotal->section_name_snapshot }}</dt>
                        <dd class="tabular-nums text-gray-900">{{ $sectionTotal->sales_cents->format() }}</dd>
                    </div>
                @empty
                    <p class="text-sm text-gray-500">No section totals recorded.</p>
                @endforelse
            </dl>
        </x-form.section>

        <x-form.section title="Notes" :collapsible="false">
            <p class="whitespace-pre-line text-sm text-gray-900">{{ $dailyEntry->notes ?: '—' }}</p>
        </x-form.section>

        <x-form.section title="Reconciliation" :collapsible="false">
            <ul class="space-y-2">
                @foreach ($reconciliationChecks as $check)
                    <li class="flex items-center justify-between gap-3 text-sm {{ $check->severity === \Modules\Entry\Enums\ReconciliationSeverity::Warning ? 'text-amber-700' : 'text-gray-600' }}">
                        <span>{{ $check->label }}</span>
                        <span class="tabular-nums">
                            {{ $check->unit === \Modules\Entry\Enums\ReconciliationUnit::Count ? $check->variance : \Modules\Core\ValueObjects\Money::fromCents($check->variance)->format() }}
                        </span>
                    </li>
                @endforeach
            </ul>
        </x-form.section>

        <x-form.section title="Audit History" :collapsible="false">
            <x-audit-history :subject="$dailyEntry" :with-correlated="true" />
        </x-form.section>
    </div>
</x-layouts.app>
