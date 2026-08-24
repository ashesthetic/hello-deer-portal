<?php

declare(strict_types=1);

namespace Modules\Core\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Modules\Core\Exceptions\ReadOnlyModelException;
use Modules\Core\Support\ReadOnlyEloquentBuilder;

/**
 * Named ReadOnlyModel, not ReadOnly — `readonly` is a reserved word as
 * of PHP 8.1 (used for readonly properties/classes) and can't be a
 * trait name at all, case-insensitively.
 *
 * For a model backed by a table this app doesn't own and must never
 * write to — an externally imported lookup table like pb_departments,
 * re-imported by another application on its own schedule, not this
 * one's. See docs/external-tables.md.
 *
 * Refuses every write path outright, not just the ones a form happens
 * to expose: the ordinary Eloquent instance-level calls
 * (save/update/delete/forceDelete/create/forceCreate) below, *and*
 * every query-builder-level call (insert/insertOrIgnore/insertGetId/
 * truncate/a bulk ->update()/->delete() on ::query()) via
 * newEloquentBuilder()'s ReadOnlyEloquentBuilder — an instance-only
 * guard would still let Department::query()->update([...]) or
 * ->insert([...]) straight through, unaffected by anything overridden
 * here. Every blocked call throws ReadOnlyModelException immediately,
 * never a silent no-op.
 *
 * A model using this trait pairs it with #[NotSoftDeleted(...)] and
 * #[NotAudited(...)] — soft-deleting and auditing both exist to track
 * changes this app makes, and this app never makes any here. Does
 * *not* compose with Modules\Core\Concerns\BelongsToStore either: an
 * externally owned table has no store_id column to scope by, and nothing
 * is ever created here for BelongsToStore's creating-hook to stamp one
 * onto in the first place.
 */
trait ReadOnlyModel
{
    public function newEloquentBuilder($query): Builder
    {
        return new ReadOnlyEloquentBuilder($query);
    }

    public function save(array $options = []): never
    {
        throw ReadOnlyModelException::forMethod(static::class, 'save');
    }

    public function update(array $attributes = [], array $options = []): never
    {
        throw ReadOnlyModelException::forMethod(static::class, 'update');
    }

    public function delete(): never
    {
        throw ReadOnlyModelException::forMethod(static::class, 'delete');
    }

    public function forceDelete(): never
    {
        throw ReadOnlyModelException::forMethod(static::class, 'forceDelete');
    }

    public static function create(array $attributes = []): never
    {
        throw ReadOnlyModelException::forMethod(static::class, 'create');
    }

    public static function forceCreate(array $attributes = []): never
    {
        throw ReadOnlyModelException::forMethod(static::class, 'forceCreate');
    }
}
