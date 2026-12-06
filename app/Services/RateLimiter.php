<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\RateLimitRepository;

final class RateLimiter
{
    public function __construct(
        private readonly RateLimitRepository $repo = new RateLimitRepository(),
        private readonly ?\Closure $clock = null,
    ) {
    }

    /** Counts one attempt; false when it is over the limit. */
    public function attempt(string $bucket, int $max, int $window): bool
    {
        return $this->repo->hit($bucket, $window, $this->now()) <= $max;
    }

    /** Counts one failure without judging it. */
    public function fail(string $bucket, int $window): void
    {
        $this->repo->hit($bucket, $window, $this->now());
    }

    /** True when the bucket already holds $max failures. */
    public function tooMany(string $bucket, int $max): bool
    {
        return $this->repo->count($bucket, $this->now()) >= $max;
    }

    public function secondsLeft(string $bucket): int
    {
        return $this->repo->secondsLeft($bucket, $this->now());
    }

    public function clear(string $bucket): void
    {
        $this->repo->clear($bucket);
    }

    private function now(): int
    {
        return ($this->clock ?? time(...))();
    }
}
