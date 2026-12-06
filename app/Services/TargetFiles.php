<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Uploader, UploadException};

/** Stores the two files of a target under public/uploads: the preview image and the compiled .mind file. */
class TargetFiles
{
    private const MAX_MIND_BYTES = 8 * 1024 * 1024;

    /** @throws ValidationException */
    public function image(array $file): string
    {
        try {
            return Uploader::image($file) ?? throw new ValidationException(['image' => 'target.image_required']);
        } catch (UploadException $e) {
            throw new ValidationException(['image' => $e->getMessage()]);
        }
    }

    /** @throws ValidationException */
    public function mind(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException(['image' => 'target.mind_required']);
        }
        $size = (int) ($file['size'] ?? 0);
        if ($file['error'] !== UPLOAD_ERR_OK || $size < 1 || $size > self::MAX_MIND_BYTES || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new ValidationException(['image' => 'target.mind_invalid']);
        }
        $dir = base_path('public/uploads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $rel = 'uploads/' . bin2hex(random_bytes(10)) . '.mind';
        if (!move_uploaded_file($file['tmp_name'], base_path('public/' . $rel))) {
            throw new ValidationException(['image' => 'target.mind_invalid']);
        }
        return $rel;
    }

    public function delete(?string $rel): void
    {
        Uploader::delete($rel);
    }
}
