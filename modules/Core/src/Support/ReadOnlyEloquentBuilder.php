<?php

declare(strict_types=1);

namespace Modules\Core\Support;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Exceptions\ReadOnlyModelException;

/**
 * The query-builder half of Modules\Core\Concerns\ReadOnlyModel — blocks
 * every write path reachable through a ::query()/::where() chain, not
 * just the model-instance calls the trait overrides directly.
 * Without this, Department::query()->update([...]) or
 * Department::query()->insert([...]) would bypass the trait's
 * instance-level guards entirely — the same bulk-operation gap
 * .claude/rules/auditing.md already documents for the audit listener
 * (a query-builder call never goes through the model-instance methods
 * a trait alone can override). insert()/insertOrIgnore()/
 * insertGetId()/truncate() aren't declared on Eloquent's own Builder
 * at all (they're forwarded to the underlying query builder via
 * ForwardsCalls) — overriding them here, by name, is what actually
 * intercepts them before that forwarding happens.
 */
final class ReadOnlyEloquentBuilder extends Builder
{
    public function insert(array $values): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'insert');
    }

    public function insertOrIgnore(array $values): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'insertOrIgnore');
    }

    public function insertGetId(array $values, $sequence = null): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'insertGetId');
    }

    public function truncate(): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'truncate');
    }

    public function update(array $values): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'update');
    }

    public function delete($id = null): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'delete');
    }

    public function forceDelete(): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'forceDelete');
    }

    public function create(array $attributes = []): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'create');
    }

    public function forceCreate(array $attributes = []): never
    {
        throw ReadOnlyModelException::forMethod($this->getModel()::class, 'forceCreate');
    }
}
