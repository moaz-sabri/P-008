<?php
// Project commands for `php bin/console`: name => [description, fn (array $options): int].
declare(strict_types=1);

use App\Core\Lang;
use App\Services\{AuthService, ValidationException};
use App\Support\{Packager, UploadCleaner};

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
    'uploads:clean' => ['Delete uploads no target uses: --dry-run to only list them, --grace=3600 keeps younger files (seconds)', static function (array $o): int {
        $dry = isset($o['dry-run']);
        $files = UploadCleaner::run(base_path('public/uploads'), $dry, max(0, (int) ($o['grace'] ?? 3600)));
        foreach ($files as $file) {
            echo ($dry ? 'orphan  ' : 'deleted ') . $file . "\n";
        }
        echo count($files) . ($dry ? " orphan file(s) found.\n" : " file(s) deleted.\n");
        return 0;
    }],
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
