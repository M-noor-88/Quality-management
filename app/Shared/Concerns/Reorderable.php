<?php

declare(strict_types=1);

namespace App\Shared\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Batch reordering for `sort_order` lists (Arch §11.3). The whole batch is applied in one
 * transaction; IDs that don't exist (or fall outside the given scope) are silently ignored,
 * and surviving IDs are packed into a gap-free 0-based sequence — so a stale or tampered
 * payload can never corrupt a sibling group's order.
 */
trait Reorderable
{
    /**
     * @param  list<int>  $orderedIds  the desired order of sibling IDs
     * @param  array<string, int|string>  $scope  columns confining the reorder (e.g. process_id)
     */
    public static function reorder(array $orderedIds, array $scope = []): void
    {
        DB::transaction(function () use ($orderedIds, $scope): void {
            $key = (new static)->getKeyName();

            $query = static::query();
            foreach ($scope as $column => $value) {
                $query->where($column, $value);
            }

            $valid = $query->whereIn($key, $orderedIds)->pluck($key)
                ->map(static fn ($id): int => (int) $id)
                ->all();

            $position = 0;
            foreach ($orderedIds as $id) {
                if (! in_array((int) $id, $valid, true)) {
                    continue;
                }

                static::query()->whereKey($id)->update(['sort_order' => $position]);
                $position++;
            }
        });
    }
}
