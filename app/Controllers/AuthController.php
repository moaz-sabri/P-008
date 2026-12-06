<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Request, Response, Session};
use App\Services\{AuthException, AuthService};
use App\Support\Device;

final class AuthController
{
    public function __construct(private readonly AuthService $auth = new AuthService())
    {
    }

    public function form(Request $r): Response
    {
        if (Session::get('user_id')) {
            return Response::redirect('/targets');
        }
        return Response::view('pages/login');
    }

    public function login(Request $r): Response
    {
        try {
            $user = $this->auth->login($r->str('email', 190), (string) $r->input('password', ''), Device::id($r));
        } catch (AuthException $e) {
            Session::flash(t('login.' . $e->reason), 'danger');
            return Response::redirect('/login');
        }
        Session::regenerate();
        Session::put('user_id', (int) $user->id);
        return Response::redirect('/targets');
    }

    public function logout(Request $r): Response
    {
        Session::destroy();
        return Response::redirect('/');
    }
}
