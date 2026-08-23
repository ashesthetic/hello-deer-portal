<?php

declare(strict_types=1);

namespace Modules\Users\Enums;

/**
 * An employee's employment status — distinct from `users.is_active`
 * (a plain login on/off switch an admin can flip independently, e.g. to
 * suspend system access without touching HR status). Both are checked
 * on login: `is_active = false` OR a non-Active status (On Leave,
 * Terminated, Suspended) refuses the session regardless of role — see
 * App\Models\User::isBlockedFromLogin().
 */
enum EmploymentStatus: string
{
    case Active = 'active';
    case OnLeave = 'on_leave';
    case Terminated = 'terminated';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Active',
            self::OnLeave => 'On Leave',
            self::Terminated => 'Terminated',
            self::Suspended => 'Suspended',
        };
    }

    /**
     * Only Active may log in — On Leave, Terminated, and Suspended all
     * block it, regardless of role. Checked by LoginController alongside
     * (not instead of) is_active.
     */
    public function blocksLogin(): bool
    {
        return $this !== self::Active;
    }

    /**
     * Full Tailwind bg/text/ring class triplet for a status badge — same
     * fixed-string-per-case pattern as Role::badge(), never a dynamically
     * interpolated Tailwind class.
     */
    public function badge(): string
    {
        return match ($this) {
            self::Active => 'bg-green-50 text-green-700 ring-green-600/20',
            self::OnLeave => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            self::Terminated => 'bg-gray-50 text-gray-700 ring-gray-600/20',
            self::Suspended => 'bg-red-50 text-red-700 ring-red-600/20',
        };
    }
}
