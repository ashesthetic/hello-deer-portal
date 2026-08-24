<?php

declare(strict_types=1);

namespace Modules\Entry\Enums;

/**
 * What a ReconciliationCheck's expected/actual/variance integers actually
 * count — every check but one compares money (cents); "Fuel + Store
 * Transactions vs Total Transactions" compares a plain transaction count,
 * which isn't currency and shouldn't be run through Money::format(). The
 * Phase 3 reconciliation panel switches on this to render each row
 * correctly without needing to special-case a check by its label.
 */
enum ReconciliationUnit
{
    case Cents;
    case Count;
}
