<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Logger;
use App\Models\Target;

/** Finds (and removes) files in public/uploads that no target uses: left by a failed save, an old image or a deleted target. */
final class UploadCleaner
{
    /**
     * @param int $grace files younger than this many seconds are kept: they may belong to a save in progress
     * @return list<string> the relative paths of the orphans (deleted unless $dryRun)
     */
    public static function run(string $dir, bool $dryRun, int $grace = 3600): array
    {
        $used = [];
        foreach (Target::query()->get(['image_path', 'mind_path', 'model_path']) as $t) {
            foreach ([$t->image_path, $t->mind_path, $t->model_path] as $path) {
                if ($path) {
                    $used[basename((string) $path)] = true;
                }
            }
        }
        $orphans = [];
        foreach (glob(rtrim($dir, '/') . '/*') ?: [] as $file) {
            $name = basename($file);
            if (!is_file($file) || isset($used[$name]) || str_starts_with($name, '.') || time() - (int) filemtime($file) < $grace) {
                continue; // .htaccess / .gitkeep and files in use stay
            }
            if (!$dryRun && !@unlink($file)) {
                Logger::warning('Could not delete an orphan upload', ['file' => $name]);
                continue;
            }
            $orphans[] = 'uploads/' . $name;
        }
        return $orphans;
    }
}
