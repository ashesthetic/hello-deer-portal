<?php

declare(strict_types=1);

namespace Modules\Paystubs\Enums;

enum TaxJurisdiction: string
{
    case Federal = 'federal';
    case Alberta = 'alberta';
}
