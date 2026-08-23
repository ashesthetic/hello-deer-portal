<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Database\Eloquent\Model as EloquentModel;

/**
 * A human-readable label for an audited record — "Invoice #1042", not
 * "App\Models\Invoice #1042" — used both for the Audit row's stored
 * subject_label snapshot and for AuditValueResolver's foreign-key
 * resolution (a related record gets labeled the same way). No model is
 * required to implement anything: auditLabel() if defined, then a chain
 * of common attribute names, then a class-and-id fallback.
 */
final class AuditSubjectLabel
{
    private const ATTRIBUTE_FALLBACKS = ['name', 'title', 'label', 'invoice_number'];

    public static function for(EloquentModel $model): string
    {
        if (method_exists($model, 'auditLabel')) {
            $label = $model->auditLabel();

            if (is_string($label) && $label !== '') {
                return $label;
            }
        }

        foreach (self::ATTRIBUTE_FALLBACKS as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return class_basename($model).' #'.($model->getKey() ?? '?');
    }
}
