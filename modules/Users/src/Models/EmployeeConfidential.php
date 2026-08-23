<?php

declare(strict_types=1);

namespace Modules\Users\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Core\Attributes\Audited;
use Modules\Core\Casts\MoneyCast;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Models\Model;
use Modules\Core\ValueObjects\Money;
use Modules\Users\Enums\StatusInCanada;

/**
 * The sensitive half of an employee's record — SIN, wage, work-
 * authorization status/expiry, ID/work-permit file paths. Split from
 * `users` deliberately: see docs/adr/0006-users-and-employee-confidential.md.
 *
 * **Never** add this as a User::$with eager-load, and never let it ride
 * along in a queued job/session payload — load it explicitly only on
 * the screens that need it (edit form's work-authorization section, the
 * SIN-reveal action, the wage field). See .claude/rules/auditing.md for
 * how a SIN reveal itself must be logged as a sensitive read (a
 * controller/service concern, not this model).
 *
 * No BelongsToStore: like `users` itself (see that model's own
 * docblock), this is 1:1 identity data tied to a specific employee, not
 * independently per-store business data.
 *
 * @property int $id
 * @property int $user_id
 * @property string|null $sin_number
 * @property Money|null $hourly_wage_cents
 * @property StatusInCanada|null $status_in_canada
 * @property Carbon|null $status_expiry_date
 * @property string|null $id_file_path
 * @property string|null $id_file_original_name
 * @property string|null $work_permit_file_path
 * @property string|null $work_permit_file_original_name
 */
#[Audited(AuditTier::Operational)]
final class EmployeeConfidential extends Model implements SoftDeletable
{
    use SoftDeletes;

    protected $table = 'employee_confidential';

    protected $fillable = [
        'user_id',
        'sin_number',
        'hourly_wage_cents',
        'status_in_canada',
        'status_expiry_date',
        'id_file_path',
        'id_file_original_name',
        'work_permit_file_path',
        'work_permit_file_original_name',
    ];

    protected function casts(): array
    {
        return [
            // Laravel's built-in encrypted cast — see
            // docs/adr/0006-users-and-employee-confidential.md for why a
            // custom SinCast wasn't needed. Redacted in the audit trail
            // by column name — see config/audit.php's redact_patterns.
            'sin_number' => 'encrypted',
            'hourly_wage_cents' => MoneyCast::class,
            'status_in_canada' => StatusInCanada::class,
            'status_expiry_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * `•••-•••-123` — the last three digits only. Pure formatting, no
     * access control and no audit write; the reveal action (gated on
     * `view-sensitive-employee-data`) is what actually shows the real
     * value, and that's what gets logged as a sensitive read, not this
     * accessor. Returns null the same as the underlying value.
     */
    public function maskedSinNumber(): ?string
    {
        if ($this->sin_number === null) {
            return null;
        }

        return '•••-•••-'.substr($this->sin_number, -3);
    }
}
