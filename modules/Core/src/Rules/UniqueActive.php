<?php

declare(strict_types=1);

namespace Modules\Core\Rules;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

/**
 * Validates a column's uniqueness against non-trashed rows only — the
 * form-request-facing half of the unique-constraint fix in
 * .claude/rules/soft-deletes.md (the database-level half is the
 * Blueprint::uniqueActive() macro). Without this, editing an active
 * record would collide against a trashed row's old value the moment the
 * table's real (generated-column) unique index above is bypassed by a
 * validator that doesn't know about deleted_at at all.
 *
 *     $request->validate([
 *         'email' => ['required', 'email', UniqueActive::rule('users', 'email', $user?->id)],
 *     ]);
 */
final class UniqueActive
{
    public static function rule(string $table, string $column, int|string|null $ignoreId = null, string $idColumn = 'id'): Unique
    {
        $rule = Rule::unique($table, $column)->whereNull('deleted_at');

        return $ignoreId !== null ? $rule->ignore($ignoreId, $idColumn) : $rule;
    }
}
