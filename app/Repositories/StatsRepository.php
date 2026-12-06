<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use Illuminate\Database\QueryException;

/** Visits per target per day: `scans` (link opened) and `orders` (order button tapped). */
final class StatsRepository
{
    private const COLUMNS = ['scans', 'orders'];

    public function add(int $targetId, string $column, string $day): void
    {
        if (!in_array($column, self::COLUMNS, true)) {
            throw new \InvalidArgumentException("Unknown counter: $column");
        }
        $row = fn () => Database::table('target_stats')->where('target_id', $targetId)->where('day', $day);
        if ($row()->increment($column) > 0) {
            return;
        }
        try {
            Database::table('target_stats')->insert(['target_id' => $targetId, 'day' => $day, 'scans' => 0, 'orders' => 0, $column => 1]);
        } catch (QueryException) {
            $row()->increment($column); // another request created the row first
        }
    }

    /**
     * @param list<int> $ids
     * @return array<int,array{scans:int,orders:int,week_scans:int,week_orders:int}> keyed by target id
     */
    public function totals(array $ids, string $weekStart): array
    {
        $out = [];
        foreach ($ids as $id) {
            $out[$id] = ['scans' => 0, 'orders' => 0, 'week_scans' => 0, 'week_orders' => 0];
        }
        if ($ids === []) {
            return $out;
        }
        foreach (Database::table('target_stats')->whereIn('target_id', $ids)->get() as $row) {
            $t = &$out[(int) $row->target_id];
            $t['scans'] += (int) $row->scans;
            $t['orders'] += (int) $row->orders;
            if ($row->day >= $weekStart) {
                $t['week_scans'] += (int) $row->scans;
                $t['week_orders'] += (int) $row->orders;
            }
            unset($t);
        }
        return $out;
    }

    public function deleteFor(int $targetId): void
    {
        Database::table('target_stats')->where('target_id', $targetId)->delete();
    }
}
