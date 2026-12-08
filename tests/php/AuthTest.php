<?php
declare(strict_types=1);

require_once __DIR__ . '/support.php';

use App\Core\{Request, Session};
use App\Repositories\UserRepository;
use App\Services\{AuthException, AuthService, PlanLimits};

// Accounts live in TAM. These tests cover what this project owns: the return check,
// the session guard, renewal locking and plan limits. TAM itself is never called.
return [
    'the login page offers TAM sign-in only (no password form)' => function (): void {
        fresh();
        $page = send(request('GET', '/login'));
        assert_same(200, $page->status);
        assert_true(!str_contains($page->body, 'type="password"'));
        assert_same(405, send(request('POST', '/login'))->status, 'the old password form is gone');
    },

    'a return from TAM without the matching state is refused' => function (): void {
        fresh();
        $auth = new AuthService();
        Session::put('tam_state', 'expected');
        try {
            $auth->completeLogin('some-code', 'other');
            throw new RuntimeException('should refuse');
        } catch (AuthException $e) {
            assert_same('state', $e->reason);
        }
        // The state is single-use: even the right value fails once consumed.
        try {
            $auth->completeLogin('some-code', 'expected');
            throw new RuntimeException('should refuse');
        } catch (AuthException $e) {
            assert_same('state', $e->reason);
        }
        $r = send(new Request('GET', '/auth/callback', ['code' => 'x', 'state' => 'y'], [], [], ['REMOTE_ADDR' => '203.0.113.7'], []));
        assert_same('/login', $r->headers['Location']);
        assert_true(!isset($_SESSION['user_id']));
    },

    'private pages need a TAM session and are never cached' => function (): void {
        fresh();
        $r = send(request('GET', '/targets'));
        assert_same(302, $r->status);
        assert_same('/login', $r->headers['Location']);
        signIn(makeUser());
        assert_same('private, no-store', send(request('GET', '/targets'))->headers['Cache-Control']);
        // A deleted account loses its session.
        $_SESSION['user_id'] = 999;
        assert_same(302, send(request('GET', '/targets'))->status);
    },

    'a TAM session ended at TAM ends the session here' => function (): void {
        fresh();
        $user = makeUser();
        signIn($user);
        (new UserRepository())->saveTamSession((int) $user->id, null);
        assert_same(302, send(request('GET', '/targets'))->status);
    },

    'only one request may renew a TAM session' => function (): void {
        fresh();
        $user = makeUser();
        $users = new UserRepository();
        $seen = $users->tamSession((int) $user->id)['checked_at'] - 1000;
        \App\Models\User::query()->whereKey($user->id)->update(['tam_checked_at' => $seen]);
        assert_true($users->claimRenewal((int) $user->id, $seen));
        assert_same(false, $users->claimRenewal((int) $user->id, $seen));
    },

    'logout ends the session' => function (): void {
        fresh();
        signIn(makeUser());
        $out = send(request('POST', '/logout', ['_csrf' => Session::csrf()]));
        assert_same('/', $out->headers['Location']);
        assert_true(!isset($_SESSION['user_id']));
    },

    'plan limits: known plans map to limits, unknown plans fall back to the default' => function (): void {
        assert_same(5, PlanLimits::limit('user', 'targets'));
        assert_same(20, PlanLimits::limit('member', 'targets'));
        assert_same(PlanLimits::for('user'), PlanLimits::for('no-such-plan'));
    },
];
