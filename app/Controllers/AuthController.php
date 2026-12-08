<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{Request, Response, Session};
use App\Services\{AuthException, AuthService};

/** Accounts live in TAM: /login shows the button, /auth/login goes to TAM, /auth/callback comes back. */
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
        return Response::view('pages/login', ['accounts_enabled' => AuthService::enabled()]);
    }

    public function start(Request $r): Response
    {
        try {
            return Response::redirect($this->auth->loginUrl());
        } catch (AuthException $e) {
            Session::flash(t('login.' . $e->reason), 'danger');
            return Response::redirect('/login');
        }
    }

    public function callback(Request $r): Response
    {
        if ($r->str('error', 50) !== '') {
            Session::flash(t('login.failed'), 'danger');
            return Response::redirect('/login');
        }
        try {
            $user = $this->auth->completeLogin($r->str('code', 200), $r->str('state', 200));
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
        $this->auth->logout($this->auth->find((int) Session::get('user_id', 0)));
        Session::destroy();
        return Response::redirect('/');
    }
}
