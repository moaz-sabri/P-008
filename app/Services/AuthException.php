<?php
declare(strict_types=1);

namespace App\Services;

/** Sign-in refused: "invalid" (wrong email or password) or "throttled" (too many failures). */
final class AuthException extends \RuntimeException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct($reason);
    }
}
