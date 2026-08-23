<?php

declare(strict_types=1);

namespace Modules\Users\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Http\Controllers\Controller;
use Modules\Core\Models\Audit;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Every file this app stores for an employee lives on the private disk
 * (config('filesystems.disks.local'), storage_path('app/private')) —
 * never public/, never storage:link'd — and is only ever reachable
 * through one of these ability-gated, streamed actions. See
 * .claude/rules/users.md.
 */
final class UserDocumentController extends Controller
{
    /**
     * Lower bar than the ID/work-permit documents below: a user's own
     * photo (or any employee's, for anyone who can already see the
     * Users list) renders app-wide as an avatar — gating it on
     * `view-sensitive-employee-data` would break a staff member's own
     * avatar from ever rendering, since Staff never reaches that
     * ability. A headshot isn't the sensitive part of this module; the
     * SIN/wage/documents below are.
     */
    public function photo(User $user): StreamedResponse
    {
        abort_unless(auth()->id() === $user->id || (auth()->user()?->can('view-users') ?? false), 403);
        abort_if($user->photo_path === null, 404);

        return Storage::disk('local')->response($user->photo_path);
    }

    public function idFile(User $user): StreamedResponse
    {
        $this->authorize('view-sensitive-employee-data');

        $confidential = $user->employeeConfidential;
        abort_if($confidential?->id_file_path === null, 404);

        $this->logSensitiveRead($user, 'id_file');

        return Storage::disk('local')->download($confidential->id_file_path, $confidential->id_file_original_name ?? 'id-document');
    }

    public function workPermitFile(User $user): StreamedResponse
    {
        $this->authorize('view-sensitive-employee-data');

        $confidential = $user->employeeConfidential;
        abort_if($confidential?->work_permit_file_path === null, 404);

        $this->logSensitiveRead($user, 'work_permit_file');

        return Storage::disk('local')->download($confidential->work_permit_file_path, $confidential->work_permit_file_original_name ?? 'work-permit');
    }

    /**
     * The SIN reveal action behind Modules\Users\Views\components\sin-field
     * — returns the real value as JSON, only after logging the read.
     * Masking (the default, no-JS-call display) is a plain accessor with
     * no side effects; this is the one path that actually decrypts and
     * hands back the real SIN, so it's the one path that's audited.
     */
    public function revealSin(User $user): JsonResponse
    {
        $this->authorize('view-sensitive-employee-data');

        $confidential = $user->employeeConfidential;
        abort_if($confidential === null, 404);

        $this->logSensitiveRead($user, 'sin_number');

        return response()->json(['sin' => $confidential->sin_number]);
    }

    private function logSensitiveRead(User $user, string $field): void
    {
        Audit::write([
            'subject_type' => User::class,
            'subject_id' => $user->id,
            'subject_label' => $user->displayName(),
            'tier' => AuditTier::Operational,
            'event' => "sensitive_read:{$field}",
            'store_id' => $user->store_id,
        ]);
    }
}
