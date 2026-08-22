<?php

declare(strict_types=1);

namespace Modules\Core\Models;

use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Append-only audit trail row, written by Modules\Core\Concerns\Auditable
 * via record() below. Custom table (not spatie/laravel-activitylog) —
 * see docs/adr/0003-money-and-audit-trail.md for why. Never update or
 * delete these outside of a documented data-retention policy.
 *
 * @property int $id
 * @property int|null $store_id
 * @property class-string $auditable_type
 * @property int $auditable_id
 * @property string $action
 * @property int|null $actor_id
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property array<string, mixed> $changes
 */
final class Audit extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'store_id',
        'auditable_type',
        'auditable_id',
        'action',
        'actor_id',
        'ip_address',
        'user_agent',
        'changes',
    ];

    protected function casts(): array
    {
        return [
            'changes' => 'json',
        ];
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public static function record(EloquentModel $model, string $action, array $old, array $new): self
    {
        return self::query()->create([
            'store_id' => $model->getAttribute('store_id'),
            'auditable_type' => $model::class,
            'auditable_id' => $model->getKey(),
            'action' => $action,
            'actor_id' => Auth::id(),
            'ip_address' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 255),
            'changes' => ['old' => $old, 'new' => $new],
        ]);
    }
}
