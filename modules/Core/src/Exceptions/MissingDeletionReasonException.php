<?php

declare(strict_types=1);

namespace Modules\Core\Exceptions;

use RuntimeException;

/**
 * Thrown by Modules\Core\Listeners\AuditEloquentEvents when a
 * Financial-tier model is deleted without a reason. Use
 * $model->deleteWithReason($reason) instead of a bare ->delete() — see
 * .claude/rules/soft-deletes.md.
 */
final class MissingDeletionReasonException extends RuntimeException {}
