<?php
declare(strict_types=1);

namespace App\Services;

final class RateLimitedException extends \RuntimeException
{
    public function __construct(public readonly string $kind, public readonly int $seconds)
    {
        parent::__construct('rate_limited');
    }

    public function minutes(): int
    {
        return max(1, (int) ceil($this->seconds / 60));
    }
}
