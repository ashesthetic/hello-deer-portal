<?php

declare(strict_types=1);

namespace Modules\Core\Support;

/**
 * The result of resolving a model class's soft-delete compliance — see
 * SoftDeleteAttributeResolver::classify().
 */
final readonly class SoftDeleteClassification
{
    public function __construct(
        public bool $usesSoftDeletes,
        public ?string $notSoftDeletedReason,
    ) {}

    public function isCompliant(): bool
    {
        return $this->usesSoftDeletes || $this->notSoftDeletedReason !== null;
    }
}
