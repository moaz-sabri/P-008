<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Sign-in refused. Reasons: "state" (the return from TAM does not match this browser),
 * "failed" (TAM refused the code), "unavailable" (accounts not configured or TAM unreachable),
 * "expired" (TAM no longer accepts this session).
 */
final class AuthException extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
