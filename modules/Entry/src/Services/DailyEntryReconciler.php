<?php

declare(strict_types=1);

namespace Modules\Entry\Services;

use Illuminate\Support\Collection;
use Modules\Core\Services\Service;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\CardBrand;
use Modules\Entry\Enums\ReconciliationSeverity;
use Modules\Entry\Enums\ReconciliationUnit;
use Modules\Entry\Models\DailyEntry;
use Modules\Entry\Models\DailyEntryCardTransaction;
use Modules\Entry\Models\DailyEntryCategorySale;
use Modules\Entry\Models\DailyEntryFuelSale;
use Modules\Entry\Support\ReconciliationCheck;

/**
 * Cross-checks a DailyEntry's typed-in totals against the sum of their
 * own components — every field on the model is still typed in from the
 * report exactly as printed (see DailyEntry's migration docblock);
 * nothing here rewrites a value or blocks a save. A check's severity is
 * Informational, not Warning, once its variance is within
 * config('entry.daily_data.tolerance_cents') — 0 by default, so any
 * disagreement at all is a Warning until a store asks for slack. The
 * one non-money check (transaction counts) always uses a hardcoded
 * zero-tolerance: a transaction count disagreeing at all is a real
 * problem in a way a few cents of till rounding isn't.
 */
final class DailyEntryReconciler extends Service
{
    /**
     * @return Collection<int, ReconciliationCheck>
     */
    public function check(DailyEntry $dailyEntry): Collection
    {
        return collect([
            $this->compareMoney(
                'Fuel Sales + Item Sales vs Total Sales',
                $dailyEntry->fuel_sales_cents->add($dailyEntry->item_sales_cents),
                $dailyEntry->total_sales_cents,
            ),
            $this->compareMoney(
                'Fuel Grade Sales vs Fuel Sales',
                $this->sumFuelSales($dailyEntry),
                $dailyEntry->fuel_sales_cents,
            ),
            $this->compareMoney(
                'Sale Breakdown vs Total Sales',
                $dailyEntry->pos_sale_cents
                    ->add($dailyEntry->cash_sale_cents)
                    ->add($dailyEntry->loyalty_cents)
                    ->add($dailyEntry->coupon_cents)
                    ->subtract($dailyEntry->payouts_cents),
                $dailyEntry->total_sales_cents,
            ),
            $this->compareMoney(
                'Payout Breakdown vs Payouts',
                $this->sumPayouts($dailyEntry),
                $dailyEntry->payouts_cents,
            ),
            $this->compareMoney(
                'Category Sales vs Item Sales',
                $this->sumCategorySales($dailyEntry),
                $dailyEntry->item_sales_cents,
            ),
            $this->compareMoney(
                'Category GST vs Item GST',
                $this->sumCategoryGst($dailyEntry),
                $dailyEntry->item_gst_cents,
            ),
            $this->compareCount(
                'Fuel + Store Transactions vs Total Transactions',
                $dailyEntry->fuel_transactions + $dailyEntry->store_transactions,
                $dailyEntry->total_transactions,
            ),
            $this->compareMoney(
                'Card Totals vs POS Sale',
                $this->sumCardTotals($dailyEntry),
                $dailyEntry->pos_sale_cents,
            ),
            $this->compareMoney(
                'Loyalty Breakdown vs Loyalty Total',
                $dailyEntry->journey_discount_cents->add($dailyEntry->aeroplan_discount_cents),
                $dailyEntry->loyalty_total_cents,
            ),
        ]);
    }

    /**
     * The sum of every check's absolute variance, in cents — stored on
     * DailyEntry::variance_cents by DailyEntryService so an "entries
     * that don't balance" report doesn't need to recompute every check.
     * The one Count-unit check contributes its raw (non-cents) variance
     * too — an aggregate "how far off is this entry" figure, not a pure
     * currency total, same as the rest of this class treats it.
     */
    public function aggregateVarianceCents(DailyEntry $dailyEntry): Money
    {
        $total = $this->check($dailyEntry)->sum(fn (ReconciliationCheck $check): int => abs($check->variance));

        return Money::fromCents($total);
    }

    private function compareMoney(string $label, Money $actual, Money $expected): ReconciliationCheck
    {
        $variance = $actual->cents() - $expected->cents();
        $tolerance = (int) config('entry.daily_data.tolerance_cents', 0);

        return new ReconciliationCheck(
            label: $label,
            expected: $expected->cents(),
            actual: $actual->cents(),
            variance: $variance,
            severity: abs($variance) <= $tolerance ? ReconciliationSeverity::Informational : ReconciliationSeverity::Warning,
            unit: ReconciliationUnit::Cents,
        );
    }

    /**
     * Transaction counts never get the money tolerance — a count is
     * either right or it isn't.
     */
    private function compareCount(string $label, int $actual, int $expected): ReconciliationCheck
    {
        $variance = $actual - $expected;

        return new ReconciliationCheck(
            label: $label,
            expected: $expected,
            actual: $actual,
            variance: $variance,
            severity: $variance === 0 ? ReconciliationSeverity::Informational : ReconciliationSeverity::Warning,
            unit: ReconciliationUnit::Count,
        );
    }

    private function sumPayouts(DailyEntry $dailyEntry): Money
    {
        return $dailyEntry->pos_payout_cents
            ->add($dailyEntry->lotto_payout_cents)
            ->add($dailyEntry->cashback_payout_cents)
            ->add($dailyEntry->uhaul_payout_cents)
            ->add($dailyEntry->vendor_payout_cents);
    }

    private function sumFuelSales(DailyEntry $dailyEntry): Money
    {
        return $dailyEntry->fuelSales()->get()->reduce(
            fn (Money $carry, DailyEntryFuelSale $row): Money => $carry->add($row->sale_cents),
            Money::zero(),
        );
    }

    private function sumCategorySales(DailyEntry $dailyEntry): Money
    {
        return $dailyEntry->categorySales()->get()->reduce(
            fn (Money $carry, DailyEntryCategorySale $row): Money => $carry->add($row->sales_cents),
            Money::zero(),
        );
    }

    private function sumCategoryGst(DailyEntry $dailyEntry): Money
    {
        return $dailyEntry->categorySales()->get()->reduce(
            fn (Money $carry, DailyEntryCategorySale $row): Money => $carry->add($row->gst_cents),
            Money::zero(),
        );
    }

    private function sumCardTotals(DailyEntry $dailyEntry): Money
    {
        return $dailyEntry->cardTransactions()->get()->reduce(
            function (Money $carry, DailyEntryCardTransaction $transaction): Money {
                foreach (CardBrand::cases() as $brand) {
                    $column = $brand->column();
                    $carry = $carry->add($transaction->{$column});
                }

                return $carry;
            },
            Money::zero(),
        );
    }
}
