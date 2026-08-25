<?php

declare(strict_types=1);

namespace Modules\Entry\Http\Requests\Concerns;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Modules\Core\Contracts\CurrentStore;
use Modules\Core\Rules\AlbertaDate;
use Modules\Entry\Enums\DailyEntryStatus;

/**
 * Shared between StoreDailyEntryRequest and UpdateDailyEntryRequest —
 * see each request's own $this->route('dailyEntry') difference for the
 * one place they diverge (the duplicate-date check has to ignore the
 * record being edited).
 */
trait ValidatesDailyEntryFields
{
    /**
     * @return array<string, mixed>
     */
    protected function dailyEntryFieldRules(): array
    {
        // Save as draft skips completeness — types and the uniqueness
        // constraint still apply either way. See .claude/rules and
        // Phase 3's own brief: "Only complete entries feed reports."
        $completenessRule = $this->isDraft() ? 'nullable' : 'required';

        // Rejected outright — not just hidden from the form — from
        // anyone below super_admin, so a crafted request from an admin
        // (who can otherwise fully manage this record) can't sneak a
        // value into a field they were never shown. See
        // modules/Entry/config/entry.php's own comment on this ability
        // pair and this trait's $prohibitedUnlessSensitive usage below.
        $prohibitedUnlessSensitive = Rule::prohibitedIf(! ($this->user()?->can('manage-daily-data-sensitive') ?? false));

        return [
            // AlbertaDate only validates the string is parseable — it
            // does not normalize it. That's usually the controller's job
            // via AppDate::parse() (see .claude/rules/datetime.md), but
            // business_date is a plain calendar-day label, not a stored
            // instant (the picker labels the business day directly; see
            // this table's own migration and Modules\Core\Concerns\
            // HasBusinessDate's docblock), so the validated string is
            // passed straight through to BusinessDateCast unchanged
            // rather than round-tripped through parse()'s instant
            // conversion, which is for timestamp columns.
            'business_date' => ['required', new AlbertaDate],
            'status' => ['required', new Enum(DailyEntryStatus::class)],

            'total_sales_cents' => [$completenessRule, 'numeric'],
            'fuel_sales_cents' => [$completenessRule, 'numeric', 'min:0'],
            'item_sales_cents' => [$completenessRule, 'numeric', 'min:0'],
            // Legitimately negative — a store discount or penny-rounding
            // adjustment can go either way.
            'store_discount_cents' => [$completenessRule, 'numeric'],
            'penny_rounding_cents' => [$completenessRule, 'numeric'],
            'safedrop_count' => [$completenessRule, 'integer', 'min:0'],
            'safedrop_total_cents' => [$completenessRule, 'numeric', 'min:0'],
            'cash_on_hand_cents' => [$completenessRule, 'numeric', 'min:0'],

            'fuel_gst_cents' => [$completenessRule, 'numeric', 'min:0'],
            'item_gst_cents' => [$completenessRule, 'numeric', 'min:0'],

            'pos_sale_cents' => [$completenessRule, 'numeric', 'min:0'],
            'cash_sale_cents' => [$completenessRule, 'numeric', 'min:0'],
            'loyalty_cents' => [$completenessRule, 'numeric', 'min:0'],
            'coupon_cents' => [$completenessRule, 'numeric', 'min:0'],
            'payouts_cents' => [$completenessRule, 'numeric', 'min:0'],

            'pos_payout_cents' => [$completenessRule, 'numeric', 'min:0'],
            'lotto_payout_cents' => [$completenessRule, 'numeric', 'min:0'],
            'cashback_payout_cents' => [$completenessRule, 'numeric', 'min:0'],
            'uhaul_payout_cents' => [$completenessRule, 'numeric', 'min:0'],
            'vendor_payout_cents' => [$completenessRule, 'numeric', 'min:0'],

            'total_transactions' => [$completenessRule, 'integer', 'min:0'],
            'fuel_transactions' => [$completenessRule, 'integer', 'min:0'],
            'store_transactions' => [$completenessRule, 'integer', 'min:0'],

            // super_admin only (view-daily-data-sensitive/manage-daily-
            // data-sensitive) — always nullable regardless of draft/
            // complete status, unlike the rest of this table: a super
            // admin filling in the ordinary reconciliation doesn't
            // necessarily have void/key-override data on hand every
            // time. Omitted entirely (never rendered on a non-super-
            // admin's form) rather than submitted-and-ignored — absent
            // from the request means absent from validated(), so
            // DailyEntryController::ATTRIBUTE_FIELDS's ->only() never
            // includes the key and the existing column value is left
            // untouched by that save, not silently zeroed.
            'void_transaction_count' => [$prohibitedUnlessSensitive, 'nullable', 'integer', 'min:0'],
            'undo_key_hits' => [$prohibitedUnlessSensitive, 'nullable', 'integer', 'min:0'],
            'clear_key_hits' => [$prohibitedUnlessSensitive, 'nullable', 'integer', 'min:0'],

            'journey_discount_cents' => [$completenessRule, 'numeric', 'min:0'],
            'aeroplan_discount_cents' => [$completenessRule, 'numeric', 'min:0'],

            'notes' => ['nullable', 'string'],

            // Accessors, never real columns — a submission carrying
            // either is rejected outright rather than silently ignored.
            'total_gst_cents' => ['prohibited'],
            'loyalty_total_cents' => ['prohibited'],

            'shifts' => ['nullable', 'array'],
            'shifts.*' => ['string', 'max:255'],

            'card_transactions' => ['nullable', 'array'],
            'card_transactions.*.visa_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.mastercard_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.amex_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.commercial_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.up_credit_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.discover_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.interac_debit_cents' => ['nullable', 'numeric', 'min:0'],
            'card_transactions.*.debit_transaction_count' => ['nullable', 'integer', 'min:0'],
            'card_transactions.*.credit_transaction_count' => ['nullable', 'integer', 'min:0'],

            // Keyed by Modules\Entry\Enums\FuelGrade::value, same shape
            // as card_transactions above. volume_thousandths carries a
            // plain decimal litres string ("40.000"), not a raw scaled
            // integer — x-form.fuel-volume's value contract, same as
            // every *_cents field's decimal-dollar-string contract (see
            // .claude/rules/forms.md).
            'fuel_sales' => ['nullable', 'array'],
            'fuel_sales.*.volume_thousandths' => ['nullable', 'numeric', 'min:0'],
            'fuel_sales.*.sale_cents' => ['nullable', 'numeric', 'min:0'],

            // Not existence-validated against pb_departments — same
            // reasoning as StoreSectionRequest's department_ids: a
            // submitted id going stale between page-load and submit is
            // the orphan case the save already handles gracefully
            // (DailyEntryService::upsertCategorySales() falls back to
            // "Unknown category"), not an error to reject at the door.
            'category_sales' => ['nullable', 'array'],
            'category_sales.*.department_id' => ['required', 'string', 'max:6'],
            'category_sales.*.sales_cents' => ['nullable', 'numeric', 'min:0'],
            'category_sales.*.gst_cents' => ['nullable', 'numeric', 'min:0'],
            'category_sales.*.item_count' => ['nullable', 'integer', 'min:0'],
        ];
    }

    protected function isDraft(): bool
    {
        return $this->input('status') === DailyEntryStatus::Draft->value;
    }

    /**
     * Rejects a duplicate (store_id, business_date) rather than a bare
     * "already taken" — per Phase 2's brief, the message links to the
     * existing entry. The message itself stays plain text (Blade's
     * error directive escapes it by default, so hand-building an <a>
     * tag inside the string would either render as literal text or
     * need the view to deliberately unescape it); the existing entry's
     * id is flashed separately so the create/edit view can render a
     * real link next to the field error. $ignoreDailyEntryId is null on
     * create, the record's own id on update (so editing an entry
     * doesn't collide with itself).
     */
    protected function withDuplicateBusinessDateCheck(Validator $validator, ?int $ignoreDailyEntryId): void
    {
        $validator->after(function (Validator $validator) use ($ignoreDailyEntryId): void {
            $businessDate = $this->input('business_date');

            if (! is_string($businessDate) || $businessDate === '') {
                return;
            }

            $storeId = app(CurrentStore::class)->id();

            $existingId = DB::table('daily_entries')
                ->where('store_id', $storeId)
                ->where('business_date', $businessDate)
                ->whereNull('deleted_at')
                ->when($ignoreDailyEntryId !== null, fn ($query) => $query->where('id', '!=', $ignoreDailyEntryId))
                ->value('id');

            if ($existingId === null) {
                return;
            }

            $validator->errors()->add('business_date', 'An entry for this business date already exists.');
            session()->flash('duplicate_daily_entry_id', $existingId);
        });
    }
}
