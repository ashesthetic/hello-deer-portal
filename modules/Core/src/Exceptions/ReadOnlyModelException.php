<?php

declare(strict_types=1);

namespace Modules\Core\Exceptions;

use RuntimeException;

/**
 * Thrown by every write path Modules\Core\Concerns\ReadOnly blocks —
 * a model backed by a table this app doesn't own (see
 * docs/external-tables.md) refuses the write outright rather than
 * silently no-op-ing.
 */
final class ReadOnlyModelException extends RuntimeException
{
    public static function forMethod(string $model, string $method): self
    {
        return new self("{$model} is read-only (backed by an externally owned table) — ->{$method}() is not permitted. See docs/external-tables.md.");
    }
}
