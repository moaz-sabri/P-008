<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Logger, Session};
use App\Models\User;
use App\Repositories\UserRepository;
use MsConnect\{MsClient, MsException};

/**
 * Sign-in through MS only: MS owns accounts, passwords and plans. This project keeps the
 * MS id, name, plan key and the MS refresh token; the signed-in user lives in the PHP session.
 * Every MS_CHECK seconds the MS session is renewed; MS rejected it → the session ends,
 * MS unreachable → keep working.
 */
final class AuthService
{
    private const MS_CHECK = 900;
    private const STATE_KEY = 'ms_state';

    public function __construct(private readonly UserRepository $users = new UserRepository())
    {
    }

    /** @throws AuthException */
    public function loginUrl(): string
    {
        $state = bin2hex(random_bytes(16));
        Session::put(self::STATE_KEY, $state);
        return self::ms()->authorizeUrl($state);
    }

    /** Back from MS with ?code&state: exchange the code server-to-server. @throws AuthException */
    public function completeLogin(string $code, string $state): User
    {
        $expected = (string) Session::get(self::STATE_KEY, '');
        Session::forget(self::STATE_KEY);
        if ($code === '' || $expected === '' || !hash_equals($expected, $state)) {
            throw new AuthException('state');
        }

        try {
            $tokens = self::ms()->exchangeCode($code);
        } catch (MsException $e) {
            Logger::error('MS code exchange failed: ' . $e->errorCode . ' — ' . $e->getMessage());
            throw new AuthException($e->errorCode === 'unreachable' ? 'unavailable' : 'failed');
        }

        $ms = (array) ($tokens['user'] ?? []);
        $msUid = (string) ($ms['uid'] ?? '');
        if ($msUid === '' || empty($tokens['refresh_token'])) {
            Logger::error('MS token response incomplete: ' . implode(',', array_keys($tokens)));
            throw new AuthException('failed');
        }

        $user = $this->users->findByMsUid($msUid)
            ?? $this->users->createFromMs($msUid, (string) ($ms['name'] ?? ''), (string) ($ms['plan'] ?? 'user'));
        $this->users->saveMsSession((int) $user->id, (string) $tokens['refresh_token'], (string) ($ms['name'] ?? ''), (string) ($ms['plan'] ?? ''));

        return $this->users->find((int) $user->id) ?? throw new AuthException('failed');
    }

    /** The signed-in user, renewing the MS session when due; null = signed out. */
    public function current(int $id): ?User
    {
        $user = $id > 0 ? $this->users->find($id) : null;
        if ($user === null) {
            return null;
        }
        $session = $this->users->msSession($id);
        if ($session['refresh'] === null) {
            return null;
        }
        if (time() - $session['checked_at'] < self::MS_CHECK || !self::enabled()
            || !$this->users->claimRenewal($id, $session['checked_at'])) {
            return $user;
        }
        try {
            $tokens = self::ms()->refresh($session['refresh']);
        } catch (MsException $e) {
            if ($e->isRejected()) {
                $this->users->saveMsSession($id, null);
                return null;
            }
            Logger::error('MS refresh failed: ' . $e->errorCode . ' — ' . $e->getMessage());
            return $user;
        }
        $ms = (array) ($tokens['user'] ?? []);
        $this->users->saveMsSession($id, (string) ($tokens['refresh_token'] ?? ''), (string) ($ms['name'] ?? ''), (string) ($ms['plan'] ?? ''));
        return $this->users->find($id);
    }

    /** Live check with MS before a sensitive operation. @throws AuthException */
    public function requireLiveSession(User $user): void
    {
        $refresh = $this->users->msSession((int) $user->id)['refresh'];
        try {
            $result = $refresh ? self::ms()->verify($refresh) : ['active' => false];
        } catch (MsException) {
            throw new AuthException('unavailable');
        }
        if (empty($result['active'])) {
            $this->users->saveMsSession((int) $user->id, null);
            throw new AuthException('expired');
        }
    }

    public function logout(?User $user): void
    {
        if ($user !== null) {
            $refresh = $this->users->msSession((int) $user->id)['refresh'];
            if ($refresh && self::enabled()) {
                self::ms()->revoke($refresh);
            }
            $this->users->saveMsSession((int) $user->id, null);
        }
    }

    public function find(int $id): ?User
    {
        return $this->users->find($id);
    }

    /** The private MS client is installed and configured. */
    public static function enabled(): bool
    {
        return class_exists(MsClient::class) && MsClient::fromEnv('env') !== null;
    }

    /** @throws AuthException */
    private static function ms(): MsClient
    {
        $client = class_exists(MsClient::class) ? MsClient::fromEnv('env') : null;
        return $client ?? throw new AuthException('unavailable');
    }
}
