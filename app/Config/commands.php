<?php
// Project commands for `php bin/console`: name => [description, fn (array $options): int].
declare(strict_types=1);

use App\Support\{Packager, UploadCleaner};

return [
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
