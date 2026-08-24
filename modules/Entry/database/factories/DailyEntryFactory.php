<?php

declare(strict_types=1);

namespace Modules\Entry\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Core\ValueObjects\Money;
use Modules\Entry\Enums\DailyEntryStatus;
use Modules\Entry\Models\DailyEntry;

/**
 * Produces one internally-coherent day by construction (fuel + item =
 * total, ~5% GST, sale breakdown sums to total, payout breakdown sums
 * to payouts) — a plausible "balanced" default. The deliberately
 * unbalanced seeded example (see EntryDatabaseSeeder) uses the
 * unbalanced() state below rather than a randomly-inconsistent default,
 * so most factory-made entries look right out of the box.
 *
 * @extends Factory<DailyEntry>
 */
final class DailyEntryFactory extends Factory
{
    protected $model = DailyEntry::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $fuelSales = fake()->numberBetween(80_000, 350_000);
        $itemSales = fake()->numberBetween(120_000, 400_000);
        $totalSales = $fuelSales + $itemSales;

        $posSale = (int) round($totalSales * 0.72);
        $cashSale = $totalSales - $posSale;

        $payouts = fake()->numberBetween(0, 5_000);
        $posPayout = (int) round($payouts * 0.3);
        $lottoPayout = (int) round($payouts * 0.3);
        $cashbackPayout = (int) round($payouts * 0.2);
        $uhaulPayout = (int) round($payouts * 0.1);
        $vendorPayout = $payouts - $posPayout - $lottoPayout - $cashbackPayout - $uhaulPayout;

        $fuelTransactions = fake()->numberBetween(80, 220);
        $storeTransactions = fake()->numberBetween(150, 400);

        $safedropCount = fake()->numberBetween(2, 5);

        return [
            // store_id: left to BelongsToStore's auto-fill on create, same
            // as SectionFactory/DemoExpenseFactory. business_date: left to
            // HasBusinessDate's auto-fill unless the caller (typically
            // EntryDatabaseSeeder, spreading entries across a month)
            // overrides it explicitly.
            'created_by' => User::factory(),
            'status' => DailyEntryStatus::Complete,

            // Money::fromCents(), never a bare int — MoneyCast::set()
            // treats a raw scalar as DOLLARS, so a bare int here would
            // silently be 100x too large.
            'total_sales_cents' => Money::fromCents($totalSales),
            'fuel_sales_cents' => Money::fromCents($fuelSales),
            'item_sales_cents' => Money::fromCents($itemSales),
            'store_discount_cents' => Money::fromCents(-fake()->numberBetween(0, 2_000)),
            'penny_rounding_cents' => Money::fromCents(fake()->numberBetween(-5, 5)),
            'safedrop_count' => $safedropCount,
            'safedrop_total_cents' => Money::fromCents($safedropCount * fake()->numberBetween(20_000, 50_000)),
            'cash_on_hand_cents' => Money::fromCents(fake()->numberBetween(30_000, 80_000)),

            'fuel_gst_cents' => Money::fromCents((int) round($fuelSales * 0.05)),
            'item_gst_cents' => Money::fromCents((int) round($itemSales * 0.05)),

            'pos_sale_cents' => Money::fromCents($posSale),
            'cash_sale_cents' => Money::fromCents($cashSale),
            'loyalty_cents' => Money::fromCents(fake()->numberBetween(0, 3_000)),
            'coupon_cents' => Money::fromCents(fake()->numberBetween(0, 1_500)),
            'payouts_cents' => Money::fromCents($payouts),

            'pos_payout_cents' => Money::fromCents($posPayout),
            'lotto_payout_cents' => Money::fromCents($lottoPayout),
            'cashback_payout_cents' => Money::fromCents($cashbackPayout),
            'uhaul_payout_cents' => Money::fromCents($uhaulPayout),
            'vendor_payout_cents' => Money::fromCents($vendorPayout),

            'total_transactions' => $fuelTransactions + $storeTransactions,
            'fuel_transactions' => $fuelTransactions,
            'store_transactions' => $storeTransactions,

            // super_admin only (view-daily-data-sensitive/manage-daily-
            // data-sensitive) — plain small counts, no relationship to
            // any other field on this table to stay internally
            // consistent with.
            'void_transaction_count' => fake()->numberBetween(0, 5),
            'undo_key_hits' => fake()->numberBetween(0, 10),
            'clear_key_hits' => fake()->numberBetween(0, 10),

            'journey_discount_cents' => Money::fromCents(fake()->numberBetween(0, 1_500)),
            'aeroplan_discount_cents' => Money::fromCents(fake()->numberBetween(0, 1_500)),

            'notes' => null,
        ];
    }

    public function draft(): self
    {
        return $this->state(fn (): array => ['status' => DailyEntryStatus::Draft]);
    }

    /**
     * Deliberately disagrees total_sales_cents with its own components
     * (fuel_sales + item_sales) — for DailyEntryReconciler (Phase 2) to
     * flag as a warning. Reconciliation never blocks a save; this state
     * exists purely to give that panel something real to show.
     */
    public function unbalanced(): self
    {
        return $this->state(function (array $attributes): array {
            /** @var Money $totalSales */
            $totalSales = $attributes['total_sales_cents'];

            return [
                'total_sales_cents' => $totalSales->add(Money::fromCents(fake()->numberBetween(500, 5_000))),
            ];
        });
    }
}
