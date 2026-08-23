<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\HasAudits;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Enums\Country;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\RoleAssignmentException;
use Modules\Core\Models\Store;
use Modules\Core\Services\UserRoleService;
use Modules\Users\Enums\EmploymentStatus;
use Modules\Users\Enums\Province;
use Modules\Users\Enums\Relationship;
use Modules\Users\Models\EmployeeConfidential;
use Modules\Users\Models\Team;

/**
 * The confidential half (SIN, wage, work-authorization docs) has a
 * relation (employeeConfidential(), below) but is deliberately never
 * eager-loaded — no $with entry, loaded explicitly only where a screen
 * genuinely needs it — see EmployeeConfidential's own docblock and
 * docs/adr/0006-users-and-employee-confidential.md. Every employee has a
 * login and every login has employee data: both directions enforced at
 * the service layer (Modules\Users\Services\UserService), one
 * transaction, one audit correlation ID — not by a DB constraint, since
 * the two tables are created in the same request but employee_confidential
 * can't exist before users.id does.
 *
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int|null $store_id
 * @property Role $role
 * @property bool $is_active
 * @property string|null $full_legal_name
 * @property string|null $preferred_name
 * @property Carbon|null $date_of_birth
 * @property string|null $street_address
 * @property string|null $postal_code
 * @property Province|null $province
 * @property Country|null $country
 * @property string|null $phone
 * @property string|null $alternate_phone
 * @property string|null $ec_name
 * @property Relationship|null $ec_relationship
 * @property string|null $ec_street_address
 * @property string|null $ec_postal_code
 * @property Province|null $ec_province
 * @property Country|null $ec_country
 * @property string|null $ec_phone
 * @property string|null $ec_alternate_phone
 * @property string|null $position
 * @property int|null $team_id
 * @property Carbon|null $hire_date
 * @property string|null $photo_path
 * @property EmploymentStatus $status
 */
#[Fillable([
    'name', 'email', 'password', 'store_id', 'role', 'is_active',
    'full_legal_name', 'preferred_name', 'date_of_birth',
    'street_address', 'postal_code', 'province', 'country', 'phone', 'alternate_phone',
    'ec_name', 'ec_relationship', 'ec_street_address', 'ec_postal_code', 'ec_province', 'ec_country', 'ec_phone', 'ec_alternate_phone',
    'position', 'team_id', 'hire_date', 'photo_path', 'status',
])]
#[Hidden(['password', 'remember_token'])]
#[Audited(AuditTier::Operational)]
class User extends Authenticatable implements SoftDeletable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasAudits, HasFactory, Notifiable, SoftDeletes;

    /**
     * A trashed user's confidential row (SIN, wage, work-auth docs)
     * trashes with it, in the same transaction and correlation ID — and
     * only a restore of *this same* delete operation brings it back too
     * (Modules\Core\Support\SoftDeleteCascade's usual guarantee). This is
     * about delete/restore lockstep only — it has nothing to do with
     * eager-loading; employeeConfidential is still never in $with, and
     * this cascade never touches the private-disk files themselves (see
     * EmployeeConfidential's own docblock).
     *
     * @var array<int, string>
     */
    protected array $cascadeDeletes = ['employeeConfidential'];

    /**
     * Blocks the last super_admin from being deleted from anywhere — not
     * just through UserRoleService. This now guards an ordinary soft
     * delete too (User uses Modules\Core\Concerns\SoftDeletes, same as
     * every other model — see .claude/rules/soft-deletes.md), with no
     * logic change needed: UserRoleService::isLastSuperAdmin()'s count
     * already excludes trashed rows via the standard SoftDeletingScope.
     * Deliberately still NOT scoped with BelongsToStore: the login query
     * has to find a user before a "current store" exists.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            if (UserRoleService::isLastSuperAdmin($user)) {
                throw new RoleAssignmentException('Cannot delete the last super admin.');
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'date_of_birth' => 'date',
            'hire_date' => 'date',
            'status' => EmploymentStatus::class,
            'country' => Country::class,
            'ec_country' => Country::class,
            'province' => Province::class,
            'ec_province' => Province::class,
            'ec_relationship' => Relationship::class,
        ];
    }

    /**
     * The store this user is assigned to. Not every user needs one set —
     * CurrentStoreResolver falls back to config('core.default_store_id')
     * when it's null. Deliberately NOT scoped with BelongsToStore: the
     * login query has to find a user *before* a "current store" exists.
     */
    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    /**
     * Display-only — chains withTrashed() so a user whose team was
     * later soft-deleted still shows its name (see
     * .claude/rules/soft-deletes.md's "Broken display relations"
     * section). The *selection* list for the create/edit form's team
     * <select> is a separate, plain, unscoped query the controller
     * builds itself — never this relation — so a deleted team can never
     * be newly assigned.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class)->withTrashed();
    }

    /**
     * Never eager-load this (no $with entry, ever) and never let it ride
     * along in a queued job/session payload — see this class's own
     * docblock and EmployeeConfidential's.
     *
     * @return HasOne<EmployeeConfidential, $this>
     */
    public function employeeConfidential(): HasOne
    {
        return $this->hasOne(EmployeeConfidential::class);
    }

    /**
     * `is_active = false` (a plain login on/off switch) OR an employment
     * status other than Active (On Leave/Terminated/Suspended) both
     * refuse a session — see Modules\Users\Enums\EmploymentStatus's own
     * docblock for why these are two separate flags rather than one.
     */
    public function isBlockedFromLogin(): bool
    {
        return ! $this->is_active || $this->status->blocksLogin();
    }

    /**
     * Falls back to the legal name everywhere a display name is needed,
     * per CLAUDE.md's Phase 2 spec ("falls back to legal name everywhere
     * it's displayed").
     */
    public function displayName(): string
    {
        return $this->preferred_name ?: $this->full_legal_name ?: $this->name;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isManager(): bool
    {
        return $this->role === Role::Manager;
    }

    public function isStaff(): bool
    {
        return $this->role === Role::Staff;
    }

    public function hasAtLeast(Role $role): bool
    {
        return $this->role->atLeast($role);
    }
}
