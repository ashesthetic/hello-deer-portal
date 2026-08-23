<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * The only two countries an address block (employee, emergency contact,
 * and eventually a vendor in Accounting) may be in. Deliberately narrow
 * — province list and postal-code format both depend on which one, so
 * "any country" would mean giving up validation entirely.
 *
 * The province/state list itself lives in Modules\Users\Enums\Province
 * (`Province::forCountry()`/`Province::isValidForCountry()`), not here —
 * Core can't depend on a business module's enum (the module-boundary
 * rule runs the other direction: modules may depend on Core, never the
 * reverse), so this enum stays deliberately minimal and lets whichever
 * module owns the province list re-derive against it.
 */
enum Country: string
{
    case Canada = 'CA';
    case UnitedStates = 'US';

    public function label(): string
    {
        return match ($this) {
            self::Canada => 'Canada',
            self::UnitedStates => 'United States',
        };
    }
}
