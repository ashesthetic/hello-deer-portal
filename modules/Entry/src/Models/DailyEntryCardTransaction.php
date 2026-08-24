<?php

declare(strict_types=1);

namespace Modules\Entry\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\BelongsToStore;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\Terminal;

/**
 * A cascade child of DailyEntry (see DailyEntry::$cascadeDeletes) — one
 * row per terminal (pos, afd). Both rows always exist alongside the
 * parent, zeroed if unused. See this table's own migration docblock and
 * Modules\Entry\Enums\CardBrand for the brand-to-column mapping both
 * form panels iterate.
 *
 * @property Money $visa_cents
 * @property Money $mastercard_cents
 * @property Money $amex_cents
 * @property Money $commercial_cents
 * @property Money $up_credit_cents UnionPay Credit
 * @property Money $discover_cents
 * @property Money $interac_debit_cents
 */
#[Audited(AuditTier::Financial)]
final class DailyEntryCardTransaction extends Model implements SoftDeletable
{
    use BelongsToStore, SoftDeletes;

    protected $fillable = [
        'store_id',
        'daily_entry_id',
        'terminal',
        'visa_cents',
        'mastercard_cents',
        'amex_cents',
        'commercial_cents',
        'up_credit_cents',
        'discover_cents',
        'interac_debit_cents',
        'debit_transaction_count',
        'credit_transaction_count',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'terminal' => Terminal::class,
            'visa_cents' => MoneyCast::class,
            'mastercard_cents' => MoneyCast::class,
            'amex_cents' => MoneyCast::class,
            'commercial_cents' => MoneyCast::class,
            'up_credit_cents' => MoneyCast::class,
            'discover_cents' => MoneyCast::class,
            'interac_debit_cents' => MoneyCast::class,
            'debit_transaction_count' => 'integer',
            'credit_transaction_count' => 'integer',
        ];
    }

    public function dailyEntry(): BelongsTo
    {
        return $this->belongsTo(DailyEntry::class)->withTrashed();
    }
}
