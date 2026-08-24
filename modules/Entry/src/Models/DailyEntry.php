<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\BusinessDateCast;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\HasBusinessDate;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\Models\Store;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\DailyEntryStatus;

/**
 * The parent record of a store's daily till/shift reconciliation — see
 * this table's own migration docblock for the full field-by-field
 * reasoning (what's typed in verbatim, what's an accessor, what's
 * reconciler output). $cascadeDeletes covers every child table so one
 * ->deleteWithReason() call soft-deletes the whole tree under one
 * correlation ID — see .claude/rules/soft-deletes.md.
 *
 * @property Money $total_sales_cents
 * @property Money $fuel_sales_cents
 * @property Money $item_sales_cents
 * @property Money $store_discount_cents
 * @property Money $penny_rounding_cents
 * @property int $safedrop_count
 * @property Money $safedrop_total_cents
 * @property Money $cash_on_hand_cents
 * @property Money $fuel_gst_cents
 * @property Money $item_gst_cents
 * @property Money $pos_sale_cents
 * @property Money $cash_sale_cents
 * @property Money $loyalty_cents
 * @property Money $coupon_cents
 * @property Money $payouts_cents
 * @property Money $pos_payout_cents
 * @property Money $lotto_payout_cents
 * @property Money $cashback_payout_cents
 * @property Money $uhaul_payout_cents
 * @property Money $vendor_payout_cents
 * @property int $total_transactions
 * @property int $fuel_transactions
 * @property int $store_transactions
 * @property int $void_transaction_count super_admin only — see view-daily-data-sensitive/manage-daily-data-sensitive
 * @property int $undo_key_hits super_admin only — see view-daily-data-sensitive/manage-daily-data-sensitive
 * @property int $clear_key_hits super_admin only — see view-daily-data-sensitive/manage-daily-data-sensitive
 * @property Money $journey_discount_cents
 * @property Money $aeroplan_discount_cents
 * @property Money $variance_cents
 * @property-read Money $total_gst_cents fuel_gst_cents + item_gst_cents — not a column
 * @property-read Money $loyalty_total_cents journey_discount_cents + aeroplan_discount_cents — not a column
 */
#[Audited(AuditTier::Financial)]
final class DailyEntry extends Model implements SoftDeletable
{
    use BelongsToStore, HasBusinessDate, SoftDeletes;

    /** @var array<int, string> */
    protected array $cascadeDeletes = ['shifts', 'cardTransactions', 'fuelSales', 'categorySales', 'sectionTotals'];

    protected $fillable = [
        'store_id',
        'business_date',
        'status',
        'total_sales_cents',
        'fuel_sales_cents',
        'item_sales_cents',
        'store_discount_cents',
        'penny_rounding_cents',
        'safedrop_count',
        'safedrop_total_cents',
        'cash_on_hand_cents',
        'fuel_gst_cents',
        'item_gst_cents',
        'pos_sale_cents',
        'cash_sale_cents',
        'loyalty_cents',
        'coupon_cents',
        'payouts_cents',
        'pos_payout_cents',
        'lotto_payout_cents',
        'cashback_payout_cents',
        'uhaul_payout_cents',
        'vendor_payout_cents',
        'total_transactions',
        'fuel_transactions',
        'store_transactions',
        'void_transaction_count',
        'undo_key_hits',
        'clear_key_hits',
        'journey_discount_cents',
        'aeroplan_discount_cents',
        'notes',
        'created_by',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'business_date' => BusinessDateCast::class,
            'status' => DailyEntryStatus::class,

            'total_sales_cents' => MoneyCast::class,
            'fuel_sales_cents' => MoneyCast::class,
            'item_sales_cents' => MoneyCast::class,
            'store_discount_cents' => MoneyCast::class,
            'penny_rounding_cents' => MoneyCast::class,
            'safedrop_count' => 'integer',
            'safedrop_total_cents' => MoneyCast::class,
            'cash_on_hand_cents' => MoneyCast::class,

            'fuel_gst_cents' => MoneyCast::class,
            'item_gst_cents' => MoneyCast::class,

            'pos_sale_cents' => MoneyCast::class,
            'cash_sale_cents' => MoneyCast::class,
            'loyalty_cents' => MoneyCast::class,
            'coupon_cents' => MoneyCast::class,
            'payouts_cents' => MoneyCast::class,

            'pos_payout_cents' => MoneyCast::class,
            'lotto_payout_cents' => MoneyCast::class,
            'cashback_payout_cents' => MoneyCast::class,
            'uhaul_payout_cents' => MoneyCast::class,
            'vendor_payout_cents' => MoneyCast::class,

            'total_transactions' => 'integer',
            'fuel_transactions' => 'integer',
            'store_transactions' => 'integer',

            'void_transaction_count' => 'integer',
            'undo_key_hits' => 'integer',
            'clear_key_hits' => 'integer',

            'journey_discount_cents' => MoneyCast::class,
            'aeroplan_discount_cents' => MoneyCast::class,

            'variance_cents' => MoneyCast::class,
        ];
    }

    /**
     * NOT a column — see this table's migration docblock. Rejected by
     * StoreDailyEntryRequest/UpdateDailyEntryRequest if submitted.
     */
    protected function totalGstCents(): Attribute
    {
        return Attribute::make(get: fn (): Money => $this->fuel_gst_cents->add($this->item_gst_cents));
    }

    /**
     * NOT a column — see this table's migration docblock. Rejected by
     * StoreDailyEntryRequest/UpdateDailyEntryRequest if submitted.
     */
    protected function loyaltyTotalCents(): Attribute
    {
        return Attribute::make(get: fn (): Money => $this->journey_discount_cents->add($this->aeroplan_discount_cents));
    }

    /**
     * Derived, read-only — the count of shift-number rows entered, not
     * a separately typed value. See daily_entry_shifts's own migration
     * docblock.
     */
    public function shiftCount(): int
    {
        return $this->shifts()->count();
    }

    /**
     * @return HasMany<DailyEntryShift, $this>
     */
    public function shifts(): HasMany
    {
        return $this->hasMany(DailyEntryShift::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<DailyEntryCardTransaction, $this>
     */
    public function cardTransactions(): HasMany
    {
        return $this->hasMany(DailyEntryCardTransaction::class);
    }

    /**
     * @return HasMany<DailyEntryFuelSale, $this>
     */
    public function fuelSales(): HasMany
    {
        return $this->hasMany(DailyEntryFuelSale::class);
    }

    /**
     * @return HasMany<DailyEntryCategorySale, $this>
     */
    public function categorySales(): HasMany
    {
        return $this->hasMany(DailyEntryCategorySale::class);
    }

    /**
     * @return HasMany<DailyEntrySectionTotal, $this>
     */
    public function sectionTotals(): HasMany
    {
        return $this->hasMany(DailyEntrySectionTotal::class);
    }

    /**
     * @return HasOne<DailyEntryCardTransaction, $this>
     */
    public function posCardTransaction(): HasOne
    {
        return $this->hasOne(DailyEntryCardTransaction::class)->where('terminal', 'pos');
    }

    /**
     * @return HasOne<DailyEntryCardTransaction, $this>
     */
    public function afdCardTransaction(): HasOne
    {
        return $this->hasOne(DailyEntryCardTransaction::class)->where('terminal', 'afd');
    }

    /**
     * Store lives in Core; allowed cross-module read
     * (docs/adr/0001-module-boundaries.md). Needed for Factory::for()'s
     * relation-name-guessing convention, same as Section::store().
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }
}
