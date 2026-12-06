<?php
declare(strict_types=1);

require_once __DIR__ . '/support.php';

use App\Core\Session;
use App\Repositories\RateLimitRepository;
use App\Services\{AuthException, AuthService, RateLimiter, ValidationException};

return [
    'creating accounts validates email and password' => function (): void {
        fresh();
        $auth = new AuthService();
        assert_throws(fn () => $auth->createUser('not-an-email', 'a-long-password'), ValidationException::class);
        assert_throws(fn () => $auth->createUser('a@example.com', 'short'), ValidationException::class);
        assert_throws(fn () => $auth->createUser('a@example.com', str_repeat('x', 73)), ValidationException::class);
        $user = $auth->createUser(' A@Example.com ', 'a-long-password');
        assert_same('a@example.com', $user->email);
        assert_true(password_verify('a-long-password', $user->password_hash));
        assert_throws(fn () => $auth->createUser('a@example.com', 'another-long-password'), ValidationException::class);
    },

    'login accepts the right password and refuses the rest' => function (): void {
        fresh();
        makeUser();
        $auth = new AuthService();
        assert_same('owner@example.com', $auth->login('OWNER@example.com', 'a-long-password', 'dev1')->email);
        foreach ([['owner@example.com', 'wrong-password'], ['nobody@example.com', 'a-long-password']] as [$email, $password]) {
            try {
                $auth->login($email, $password, 'dev1');
                throw new RuntimeException('login should fail');
            } catch (AuthException $e) {
                assert_same('invalid', $e->reason);
            }
        }
    },

    'five failures lock the email on that device, even for the right password, until the window ends' => function (): void {
        fresh();
        makeUser();
        $clock = new stdClass();
        $clock->now = 1_000_000;
        $auth = new AuthService(limiter: new RateLimiter(new RateLimitRepository(), fn (): int => $clock->now));
        for ($i = 0; $i < 5; $i++) {
            assert_throws(fn () => $auth->login('owner@example.com', 'bad-password', 'dev1'), AuthException::class);
        }
        try {
            $auth->login('owner@example.com', 'a-long-password', 'dev1');
            throw new RuntimeException('should be locked');
        } catch (AuthException $e) {
            assert_same('throttled', $e->reason);
        }
        // Another device is not locked; the same one is free again after the window.
        assert_same('owner@example.com', $auth->login('owner@example.com', 'a-long-password', 'dev2')->email);
        $clock->now += 901;
        assert_same('owner@example.com', $auth->login('owner@example.com', 'a-long-password', 'dev1')->email);
    },

    'login page, csrf, session and the guard' => function (): void {
        fresh();
        $user = makeUser();
        $page = send(request('GET', '/login'));
        assert_same(200, $page->status);
        assert_true(str_contains($page->body, 'name="_csrf"'));

        assert_same(403, send(request('POST', '/login', ['email' => 'owner@example.com', 'password' => 'a-long-password']))->status, 'no csrf');
        assert_true(!isset($_SESSION['user_id']));

        $csrf = Session::csrf();
        $bad = send(request('POST', '/login', ['_csrf' => $csrf, 'email' => 'owner@example.com', 'password' => 'nope-nope-nope']));
        assert_same(302, $bad->status);
        assert_same('/login', $bad->headers['Location']);
        assert_true(!isset($_SESSION['user_id']));

        $ok = send(request('POST', '/login', ['_csrf' => $csrf, 'email' => 'owner@example.com', 'password' => 'a-long-password']));
        assert_same('/targets', $ok->headers['Location']);
        assert_same((int) $user->id, $_SESSION['user_id']);
        assert_same(200, send(request('GET', '/targets'))->status);

        $out = send(request('POST', '/logout', ['_csrf' => $csrf]));
        assert_same('/', $out->headers['Location']);
        assert_true(!isset($_SESSION['user_id']));
    },

    'private pages send visitors to the login page and are never cached' => function (): void {
        fresh();
        $r = send(request('GET', '/targets'));
        assert_same(302, $r->status);
        assert_same('/login', $r->headers['Location']);
        foreach (['/targets/new', '/targets/1/edit'] as $path) {
            assert_same(302, send(request('GET', $path))->status);
        }
        signIn(makeUser());
        assert_same('private, no-store', send(request('GET', '/targets'))->headers['Cache-Control']);
        // A deleted account loses its session.
        $_SESSION['user_id'] = 999;
        assert_same(302, send(request('GET', '/targets'))->status);
    },
    'only the owner can exist and sign in' => function (): void {
        fresh();
        putenv('OWNER_EMAIL=boss@example.com');
        try {
            $auth = new AuthService();
            assert_throws(fn () => $auth->createUser('other@example.com', 'a-long-password'), ValidationException::class);
            $auth->createUser('boss@example.com', 'a-long-password');
            assert_same('boss@example.com', $auth->login('Boss@Example.com', 'a-long-password', 'dev')->email);
        } finally {
            putenv('OWNER_EMAIL');
        }
    },
];
