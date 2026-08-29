<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Guarantees a model-level operation (save/delete/restore) never leaves
 * the connection's transaction depth higher than it found it — even
 * when Modules\Core\Listeners\AuditEloquentEvents's own begin/commit
 * pairing around a Financial-tier model's save gets interrupted by an
 * exception partway through.
 *
 * The bug this exists to close: that listener opens a transaction on
 * 'saving'/'deleting'/'restoring'/'forceDeleting' and closes it on the
 * matching 'saved'/'deleted'/'restored'/'forceDeleted' event. Eloquent
 * never fires the closing event when the operation between them throws
 * (a unique-constraint violation during the actual INSERT, e.g.) — so
 * that transaction level is silently left open. When this happens
 * inside a caller's own DB::transaction() (Modules\Paystubs\Services\
 * PaystubWriter, Modules\WorkHours\Services\WorkHoursPushService, …),
 * Laravel's no-argument rollBack() only unwinds the single innermost
 * level, which may not be the caller's own — desyncing the two and
 * silently leaving part of what should have been an atomic rollback in
 * effect. Reproduced and diagnosed in
 * modules/Paystubs/tests/Feature/PaystubReissueTest.php and
 * modules/Core/tests/Unit/TransactionSafetyNetTest.php.
 *
 * The fix doesn't try to patch the listener's event-pair bookkeeping
 * directly — Eloquent has no "this save failed" event to hook, so
 * there's no reliable place inside that listener to catch the failure.
 * Instead, this wraps the actual save()/delete()/restore() call itself
 * (Modules\Core\Models\Model::save(),
 * Modules\Core\Concerns\SoftDeletes::delete()/restore()) — the one
 * place that's guaranteed to see the exception, success or failure,
 * regardless of which listener (this one, or any future one) left a
 * transaction level open. Composes safely when nested (a restore()'s
 * own internal save() call is wrapped independently) — each guard()
 * only ever rolls back to the level it personally observed before its
 * own operation began, so an inner guard cleaning up first doesn't
 * confuse an outer one still watching a higher level.
 */
final class TransactionSafetyNet
{
    public static function guard(\Closure $operation): mixed
    {
        $levelBefore = DB::transactionLevel();

        try {
            return $operation();
        } catch (Throwable $e) {
            if (DB::transactionLevel() > $levelBefore) {
                DB::rollBack($levelBefore);
            }

            throw $e;
        }
    }
}
