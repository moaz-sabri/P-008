<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{HttpException, Request, Response, Session};

/** Every state-changing request carries the session's CSRF token (field _csrf or header X-CSRF-Token). */
final class VerifyCsrf
{
    public function __invoke(Request $r, callable $next): Response
    {
        if (!Session::csrfValid($r)) {
            throw new HttpException('csrf', 403);
        }
        return $next($r);
    }
}
