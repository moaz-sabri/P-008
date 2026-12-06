<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use Illuminate\Database\QueryException;

/** Fixed-window counters, one row per bucket. */
final class RateLimitRepository
{
    /** Adds one hit to the bucket (opening a new window when the old one ended) and returns the hits in the window. */
    public function hit(string $bucket, int $window, int $now): int
    {
        return (int) Database::transaction(function () use ($bucket, $window, $now): int {
            if (random_int(1, 50) === 1) {
                Database::table('rate_limits')->where('expires_at', '<=', $now)->delete();
            }
            $row = Database::table('rate_limits')->where('bucket', $bucket)->first();
            if ($row === null || (int) $row->expires_at <= $now) {
                Database::table('rate_limits')->where('bucket', $bucket)->delete();
                try {
                    Database::table('rate_limits')->insert(['bucket' => $bucket, 'hits' => 1, 'expires_at' => $now + $window]);
                    return 1;
                } catch (QueryException) {
                    // Another request opened the window first: count into it.
                }
            }
            Database::table('rate_limits')->where('bucket', $bucket)->increment('hits');
            return (int) Database::table('rate_limits')->where('bucket', $bucket)->value('hits');
        });
    }

    public function count(string $bucket, int $now): int
    {
        return (int) Database::table('rate_limits')->where('bucket', $bucket)->where('expires_at', '>', $now)->value('hits');
    }

    /** Seconds until the window of the bucket ends (0 when there is none). */
    public function secondsLeft(string $bucket, int $now): int
    {
        return max(0, (int) Database::table('rate_limits')->where('bucket', $bucket)->value('expires_at') - $now);
    }

    public function clear(string $bucket): void
    {
        Database::table('rate_limits')->where('bucket', $bucket)->delete();
    }
}
