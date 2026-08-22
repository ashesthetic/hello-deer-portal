<?php

declare(strict_types=1);

namespace Modules\Core\Contracts;

/**
 * How every module resolves "which store is this request/record for" —
 * bound to Modules\Core\Services\CurrentStoreResolver in
 * CoreServiceProvider. Modules depend on this contract, not on how the
 * current store gets resolved (authenticated user's assignment today;
 * could grow a store-switcher, a subdomain, etc. later without any
 * module's code changing).
 */
interface CurrentStore
{
    public function id(): int;
}
