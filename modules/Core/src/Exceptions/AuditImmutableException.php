<?php

declare(strict_types=1);

namespace Modules\Core\Exceptions;

use RuntimeException;

/**
 * Thrown by Modules\Core\Models\Audit when anything tries to update or
 * delete an audit row through Eloquent. The audit trail is append-only —
 * see .claude/rules/auditing.md and the production deploy step that also
 * revokes UPDATE/DELETE on the `audits` table from the app DB user.
 */
final class AuditImmutableException extends RuntimeException {}
