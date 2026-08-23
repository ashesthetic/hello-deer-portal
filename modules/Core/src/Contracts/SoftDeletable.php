<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

/**
 * Declared by every model using Modules\Core\Concerns\SoftDeletes —
 * module:make-model's stub already pairs the two. Exists so
 * Modules\Core\Support\SoftDeleteCascade (which resolves a
 * $cascadeDeletes relation's related model dynamically, and so can't
 * otherwise give static analysis a concrete type to check restore()
 * against) has a real, checkable contract instead of a runtime-only
 * assumption. See .claude/rules/soft-deletes.md.
 */
interface SoftDeletable
{
    public function restore(): bool;
}
