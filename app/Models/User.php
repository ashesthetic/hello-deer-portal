<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Modules\Core\Attributes\Audited;
use Modules\Core\Concerns\HasAudits;
use Modules\Core\Concerns\SoftDeletes;
use Modules\Core\Contracts\SoftDeletable;
use Modules\Core\Enums\AuditTier;
use Modules\Core\Enums\Role;
use Modules\Core\Exceptions\RoleAssignmentException;
use Modules\Core\Models\Store;
use Modules\Core\Services\UserRoleService;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int|null $store_id
 * @property Role $role
 * @property bool $is_active
 */
#[Fillable(['name', 'email', 'password', 'store_id', 'role', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
#[Audited(AuditTier::Operational)]
class User extends Authenticatable implements SoftDeletable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasAudits, HasFactory, Notifiable, SoftDeletes;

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
