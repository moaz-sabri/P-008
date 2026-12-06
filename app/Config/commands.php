<?php
// Project commands for `php bin/console`: name => [description, fn (array $options): int].
declare(strict_types=1);

use App\Core\Lang;
use App\Services\{AuthService, ValidationException};
use App\Support\Packager;

/** Reads a password without echoing it (falls back to a plain line when STDIN is not a terminal). */
$ask = static function (string $label): string {
    fwrite(STDOUT, $label);
    $tty = function_exists('posix_isatty') && posix_isatty(STDIN);
    if ($tty) {
        shell_exec('stty -echo');
    }
    $line = (string) fgets(STDIN);
    if ($tty) {
        shell_exec('stty echo');
        fwrite(STDOUT, "\n");
    }
    return rtrim($line, "\r\n");
};

$run = static function (callable $action): int {
    try {
        $action();
        return 0;
    } catch (ValidationException $e) {
        foreach ($e->errors as $field => $key) {
            fwrite(STDERR, "$field: " . Lang::t($key) . "\n");
        }
        return 1;
    }
};

return [
    'user:create' => ['Create an account: --email=a@b.c (the password is asked for)', static fn (array $o): int => $run(function () use ($o, $ask): void {
        (new AuthService())->createUser((string) ($o['email'] ?? ''), (string) ($o['password'] ?? $ask('Password: ')));
        echo "Account created.\n";
    })],
    'user:password' => ['Change a password: --email=a@b.c (the password is asked for)', static fn (array $o): int => $run(function () use ($o, $ask): void {
        (new AuthService())->changePassword((string) ($o['email'] ?? ''), (string) ($o['password'] ?? $ask('New password: ')));
        echo "Password changed.\n";
    })],
    'build' => ['Pack a deployment zip into release/ (needs vendor/ and the built public/assets)', static function (array $o): int {
        try {
            echo '✓ ' . Packager::build(base_path()) . "\n";
            return 0;
        } catch (RuntimeException $e) {
            fwrite(STDERR, 'error ' . $e->getMessage() . "\n");
            return 1;
        }
    }],
];
