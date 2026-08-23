<?php

declare(strict_types=1);

namespace Modules\Core\Attributes;

use Attribute;
use InvalidArgumentException;

/**
 * Opts a model out of the universal soft-delete requirement — a
 * deliberate, reviewable exception, never a silent one: the reason is
 * required and shows up right on the class. Legitimate cases are pivot
 * tables and framework-internal models — very few.
 *
 *     #[NotSoftDeleted('Append-only audit trail — already blocks update/delete, so it can never be soft-deleted either.')]
 *     final class Audit extends Model {}
 *
 * See .claude/rules/soft-deletes.md.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final class NotSoftDeleted
{
    public function __construct(public readonly string $reason)
    {
        if (trim($reason) === '') {
            throw new InvalidArgumentException('NotSoftDeleted requires a non-empty reason.');
        }
    }
}
