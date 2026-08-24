<?php

declare(strict_types=1);

namespace Modules\Entry\Support;

use Modules\Entry\Enums\ReconciliationSeverity;
use Modules\Entry\Enums\ReconciliationUnit;

/**
 * One row of DailyEntryReconciler's output — see that class for what
 * each check compares. expected/actual/variance are always the raw
 * underlying integer (cents for a money check, a plain count for the
 * one transaction-count check) rather than a Money value object, since
 * a transaction count isn't currency and unit distinguishes the two for
 * a renderer without it needing to inspect the label.
 */
final readonly class ReconciliationCheck
{
    public function __construct(
        public string $label,
        public int $expected,
        public int $actual,
        public int $variance,
        public ReconciliationSeverity $severity,
        public ReconciliationUnit $unit = ReconciliationUnit::Cents,
    ) {}

    public function isBalanced(): bool
    {
        return $this->variance === 0;
    }
}
