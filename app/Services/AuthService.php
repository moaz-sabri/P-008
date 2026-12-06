<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use App\Repositories\UserRepository;

/** Sign-in only: there is no public registration. Accounts are created with `php bin/console user:create`. */
final class AuthService
{
    public const MIN_PASSWORD = 10;
    private const MAX_PASSWORD_BYTES = 72; // bcrypt ignores the rest
    private static ?string $dummy = null;

    public function __construct(
        private readonly UserRepository $users = new UserRepository(),
        private readonly RateLimiter $limiter = new RateLimiter(),
    ) {
    }

    /** @throws AuthException */
    public function login(string $email, string $password, string $device): User
    {
        $email = mb_strtolower(trim($email));
        [$maxEmail, $window] = (array) config('app.limits.login');
        [$maxDevice] = (array) config('app.limits.login_ip');
        $byEmail = 'login:' . sha1($email . '|' . $device);
        $byDevice = 'login-device:' . $device;

        if ($this->limiter->tooMany($byEmail, $maxEmail) || $this->limiter->tooMany($byDevice, $maxDevice)) {
            throw new AuthException('throttled');
        }
        $user = $this->users->findByEmail($email);
        // Always verify against some hash, so a missing account takes as long as a wrong password.
        $valid = password_verify($password, $user?->password_hash ?? self::dummyHash());
        if ($user === null || !$valid) {
            $this->limiter->fail($byEmail, $window);
            $this->limiter->fail($byDevice, $window);
            throw new AuthException('invalid');
        }
        $this->limiter->clear($byEmail);
        if (password_needs_rehash($user->password_hash, PASSWORD_DEFAULT)) {
            $this->users->setPassword((int) $user->id, password_hash($password, PASSWORD_DEFAULT));
        }
        return $user;
    }

    public function find(int $id): ?User
    {
        return $this->users->find($id);
    }

    /** @throws ValidationException */
    public function createUser(string $email, string $password): User
    {
        $email = mb_strtolower(trim($email));
        $errors = $this->checkPassword($password);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 190) {
            $errors['email'] = 'auth.email_invalid';
        } elseif ($this->users->findByEmail($email) !== null) {
            $errors['email'] = 'auth.email_taken';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return $this->users->create($email, password_hash($password, PASSWORD_DEFAULT));
    }

    /** @throws ValidationException */
    public function changePassword(string $email, string $password): void
    {
        $user = $this->users->findByEmail(mb_strtolower(trim($email)));
        if ($user === null) {
            throw new ValidationException(['email' => 'auth.email_unknown']);
        }
        if ($errors = $this->checkPassword($password)) {
            throw new ValidationException($errors);
        }
        $this->users->setPassword((int) $user->id, password_hash($password, PASSWORD_DEFAULT));
    }

    /** @return array<string,string> */
    private function checkPassword(string $password): array
    {
        if (mb_strlen($password) < self::MIN_PASSWORD) {
            return ['password' => 'auth.password_short'];
        }
        return strlen($password) > self::MAX_PASSWORD_BYTES ? ['password' => 'auth.password_long'] : [];
    }

    private static function dummyHash(): string
    {
        return self::$dummy ??= password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
    }
}
