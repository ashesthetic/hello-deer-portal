<?php

declare(strict_types=1);

namespace Modules\Entry\Enums;

/**
 * The card brands captured per terminal on DailyEntryCardTransaction —
 * one source for both the POS and AFD form panels (and any future
 * report) to iterate, so they can't drift apart. column() names the
 * *_cents column each brand maps to; the two transaction-count columns
 * (debit_transaction_count, credit_transaction_count) aren't brands and
 * stay off this list, addressed directly on the model/form instead.
 */
enum CardBrand: string
{
    case Visa = 'visa';
    case Mastercard = 'mastercard';
    case Amex = 'amex';
    case Commercial = 'commercial';
    case UnionPayCredit = 'up_credit';
    case Discover = 'discover';
    case InteracDebit = 'interac_debit';

    public function label(): string
    {
        return match ($this) {
            self::Visa => 'Visa',
            self::Mastercard => 'Mastercard',
            self::Amex => 'Amex',
            self::Commercial => 'Commercial',
            self::UnionPayCredit => 'UnionPay Credit',
            self::Discover => 'Discover',
            self::InteracDebit => 'Interac Debit',
        };
    }

    public function column(): string
    {
        return "{$this->value}_cents";
    }
}
