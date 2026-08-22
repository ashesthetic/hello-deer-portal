<?php

declare(strict_types=1);

namespace Modules\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest as BaseFormRequest;

/**
 * Every module form request extends this rather than the framework class
 * directly. Default authorize() is true — controllers/policies are the
 * source of truth for authorization, not the request itself, unless a
 * module has a concrete reason to override this.
 */
abstract class FormRequest extends BaseFormRequest
{
    public function authorize(): bool
    {
        return true;
    }
}
