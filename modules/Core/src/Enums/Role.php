<?php

declare(strict_types=1);

namespace Modules\Core\Enums;

/**
 * The four fixed roles, ordered by a numeric level (not enum declaration
 * order) so atLeast()/hasAtLeast() comparisons are correct regardless of
 * how cases are listed, and so a future role can slot in between two
 * existing ones without renumbering everything (levels are 10/20/30/40,
 * not 1/2/3/4). No permissions table, no Spatie — see
 * .claude/rules/authorization.md.
 */
enum Role: string
{
    case Staff = 'staff';
    case Manager = 'manager';
    case Admin = 'admin';
    case SuperAdmin = 'super_admin';

    public function level(): int
    {
        return match ($this) {
            self::Staff => 10,
            self::Manager => 20,
            self::Admin => 30,
            self::SuperAdmin => 40,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Staff => 'Staff',
            self::Manager => 'Manager',
            self::Admin => 'Admin',
            self::SuperAdmin => 'Super Admin',
        };
    }

    public function atLeast(self $role): bool
    {
        return $this->level() >= $role->level();
    }

    /**
     * Every role at or below $actor's level — the roles $actor may grant
     * to someone else. Static, not an instance method: "which roles can
     * this actor assign" isn't naturally phrased against some unrelated
     * $this role.
     *
     * @return array<int, self>
     */
    public static function assignableBy(self $actor): array
    {
        return array_values(array_filter(
            self::cases(),
            static fn (self $role): bool => $role->level() <= $actor->level(),
        ));
    }

    public function color(): string
    {
        return match ($this) {
            self::SuperAdmin => 'purple',
            self::Admin => 'blue',
            self::Manager => 'teal',
            self::Staff => 'gray',
        };
    }

    /**
     * Full Tailwind bg/text/ring class triplet, keyed off color() — a
     * fixed class string per case (never dynamically interpolated
     * Tailwind classes, which the JIT compiler can't detect).
     */
    public function badge(): string
    {
        return match ($this->color()) {
            'purple' => 'bg-purple-50 text-purple-700 ring-purple-600/20',
            'blue' => 'bg-blue-50 text-blue-700 ring-blue-600/20',
            'teal' => 'bg-teal-50 text-teal-700 ring-teal-600/20',
            default => 'bg-gray-50 text-gray-700 ring-gray-600/20',
        };
    }
}
