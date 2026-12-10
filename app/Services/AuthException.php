<?php
declare(strict_types=1);

namespace App\Services;

/**
 * Sign-in refused. Reasons: "state" (the return from MS does not match this browser),
 * "failed" (MS refused the code), "unavailable" (accounts not configured or MS unreachable),
 * "expired" (MS no longer accepts this session).
 */
final class AuthException extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
