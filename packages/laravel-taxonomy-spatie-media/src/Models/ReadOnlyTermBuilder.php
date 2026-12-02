<?php

declare(strict_types=1);

namespace SohrabAzinfar\TaxonomyMedia\Models;

use Illuminate\Database\Eloquent\Builder;
use LogicException;

/**
 * Eloquent builder for the read-only media adapter.
 *
 * The adapter's model-level guards stop instance writes, but query-builder
 * writes bypass model events entirely. Every mutating builder entry point
 * throws here so `TermMediaOwner::query()->delete()`, `->update()`, `insert()`,
 * and similar calls cannot mutate the core `terms` table.
 *
 * @extends Builder<TermMediaOwner>
 */
final class ReadOnlyTermBuilder extends Builder
{
    private const READ_ONLY_MESSAGE = 'TermMediaOwner is a read-only media adapter over the terms table. Use the core taxonomy services to change a Term.';

    /**
     * @return never
     */
    public function delete()
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @return never
     */
    public function update(array $values)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return never
     */
    public function insert(array $values)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @param  string|null  $sequence
     * @return never
     */
    public function insertGetId(array $values, $sequence = null)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @param  array<int|string, mixed>  $values
     * @return never
     */
    public function insertOrIgnore(array $values)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @param  array<int, string>  $columns
     * @param  mixed  $query
     * @return never
     */
    public function insertUsing(array $columns, $query)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @return never
     */
    public function upsert(array $values, $uniqueBy, $update = null)
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @return never
     */
    public function increment($column, $amount = 1, array $extra = [])
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }

    /**
     * @return never
     */
    public function decrement($column, $amount = 1, array $extra = [])
    {
        throw new LogicException(self::READ_ONLY_MESSAGE);
    }
}
