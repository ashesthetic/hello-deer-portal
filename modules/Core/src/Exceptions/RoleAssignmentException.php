<?php

declare(strict_types=1);

namespace Modules\Core\Exceptions;

/**
 * Thrown by Modules\Core\Services\UserRoleService (and User's own
 * `deleting` guard) when a role change or delete would violate a safety
 * rail — self-demotion, granting above the actor's level, or
 * demoting/deleting the last super_admin. See
 * .claude/rules/authorization.md.
 */
final class RoleAssignmentException extends \RuntimeException {}
