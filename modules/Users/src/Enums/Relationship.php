<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * Emergency contact relationship — a fixed, short list rather than free
 * text, so the field is filterable/reportable later without normalizing
 * a pile of inconsistent strings ("wife", "Wife", "spouse", ...).
 */
enum Relationship: string
{
    case Spouse = 'spouse';
    case Parent = 'parent';
    case Child = 'child';
    case Sibling = 'sibling';
    case Friend = 'friend';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Spouse => 'Spouse',
            self::Parent => 'Parent',
            self::Child => 'Child',
            self::Sibling => 'Sibling',
            self::Friend => 'Friend',
            self::Other => 'Other',
        };
    }
}
