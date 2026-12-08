<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\{Request, Response, Session};
use App\Services\AuthService;

/** Pages of the signed-in account: sends visitors to the sign-in page and keeps private pages out of caches. */
final class RequireAuth
{
    public function __invoke(Request $r, callable $next): Response
    {
        $id = (int) Session::get('user_id', 0);
        $user = (new AuthService())->current($id); // renews the TAM session when due
        if ($user === null) {
            Session::forget('user_id');
            return Response::redirect('/login');
        }
        $r->attributes['user'] = $user;
        return $next($r)->withHeader('Cache-Control', 'private, no-store');
    }
}
