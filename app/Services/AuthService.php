<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Logger, Session};
use App\Models\User;
use App\Repositories\UserRepository;
use TamConnect\{TamClient, TamException};

/**
 * Sign-in through TAM only: TAM owns accounts, passwords and plans. This project keeps the
 * TAM id, name, plan key and the TAM refresh token; the signed-in user lives in the PHP session.
 * Every TAM_CHECK seconds the TAM session is renewed; TAM rejected it → the session ends,
 * TAM unreachable → keep working.
 */
final class AuthService
{
    private const TAM_CHECK = 900;
    private const STATE_KEY = 'tam_state';

    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    /** @throws AuthException */
    public function loginUrl(): string
    {
        $state = bin2hex(random_bytes(16));
        Session::put(self::STATE_KEY, $state);
        return self::tam()->authorizeUrl($state);
    }

    /** Back from TAM with ?code&state: exchange the code server-to-server. @throws AuthException */
    public function completeLogin(string $code, string $state): User
    {
        $expected = (string) Session::get(self::STATE_KEY, '');
        Session::forget(self::STATE_KEY);
        if ($code === '' || $expected === '' || !hash_equals($expected, $state)) {
            throw new AuthException('state');
        }

        try {
            $tokens = self::tam()->exchangeCode($code);
        } catch (TamException $e) {
            Logger::error('TAM code exchange failed: ' . $e->errorCode . ' — ' . $e->getMessage());
            throw new AuthException($e->errorCode === 'unreachable' ? 'unavailable' : 'failed');
        }

        $tam = (array) ($tokens['user'] ?? []);
        $tamUid = (string) ($tam['uid'] ?? '');
        if ($tamUid === '' || empty($tokens['refresh_token'])) {
            Logger::error('TAM token response incomplete: ' . implode(',', array_keys($tokens)));
            throw new AuthException('failed');
        }

        $user = $this->users->findByTamUid($tamUid)
            ?? $this->users->createFromTam($tamUid, (string) ($tam['name'] ?? ''), (string) ($tam['plan'] ?? 'user'));
        $this->users->saveTamSession((int) $user->id, (string) $tokens['refresh_token'], (string) ($tam['name'] ?? ''), (string) ($tam['plan'] ?? ''));

        return $this->users->find((int) $user->id) ?? throw new AuthException('failed');
    }

    /** The signed-in user, renewing the TAM session when due; null = signed out. */
    public function current(int $id): ?User
    {
        $user = $id > 0 ? $this->users->find($id) : null;
        if ($user === null) {
            return null;
        }
        $session = $this->users->tamSession($id);
        if ($session['refresh'] === null) {
            return null;
        }
        if (time() - $session['checked_at'] < self::TAM_CHECK || !self::enabled()
            || !$this->users->claimRenewal($id, $session['checked_at'])) {
            return $user;
        }
        try {
            $tokens = self::tam()->refresh($session['refresh']);
        } catch (TamException $e) {
            if ($e->isRejected()) {
                $this->users->saveTamSession($id, null);
                return null;
            }
            Logger::error('TAM refresh failed: ' . $e->errorCode . ' — ' . $e->getMessage());
            return $user;
        }
        $tam = (array) ($tokens['user'] ?? []);
        $this->users->saveTamSession($id, (string) ($tokens['refresh_token'] ?? ''), (string) ($tam['name'] ?? ''), (string) ($tam['plan'] ?? ''));
        return $this->users->find($id);
    }

    /** Live check with TAM before a sensitive operation. @throws AuthException */
    public function requireLiveSession(User $user): void
    {
        $refresh = $this->users->tamSession((int) $user->id)['refresh'];
        try {
            $result = $refresh ? self::tam()->verify($refresh) : ['active' => false];
        } catch (TamException) {
            throw new AuthException('unavailable');
        }
        if (empty($result['active'])) {
            $this->users->saveTamSession((int) $user->id, null);
            throw new AuthException('expired');
        }
    }

    public function logout(?User $user): void
    {
        if ($user !== null) {
            $refresh = $this->users->tamSession((int) $user->id)['refresh'];
            if ($refresh && self::enabled()) {
                self::tam()->revoke($refresh);
            }
            $this->users->saveTamSession((int) $user->id, null);
        }
    }

    public function find(int $id): ?User
    {
        return $this->users->find($id);
    }

    /** The private TAM client is installed and configured. */
    public static function enabled(): bool
    {
        return class_exists(TamClient::class) && TamClient::fromEnv('env') !== null;
    }

    /** @throws AuthException */
    private static function tam(): TamClient
    {
        $client = class_exists(TamClient::class) ? TamClient::fromEnv('env') : null;
        return $client ?? throw new AuthException('unavailable');
    }
}
