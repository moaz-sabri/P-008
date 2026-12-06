<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\{Logger, Uploader, UploadException};

/** Stores the files of a target under public/uploads: the preview image, the compiled .mind file and an optional .glb model. */
class TargetFiles
{
    private const MAX_MIND_BYTES = 3 * 1024 * 1024;   // image 5 + mind 3 + model 8 MB stay under post_max_size (18M)
    private const MAX_MODEL_BYTES = 8 * 1024 * 1024;

    /** @throws ValidationException */
    public function image(array $file): string
    {
        try {
            return Uploader::image($file, 1600, 5 * 1024 * 1024) ?? throw new ValidationException(['image' => 'target.image_required']);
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
        return $this->store($file, 'mind', 'image');
    }

    /**
     * A binary glTF 2.0 file: the header says "glTF", version 2, and the length it declares matches the file.
     * @throws ValidationException
     */
    public function model(array $file): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            throw new ValidationException(['model_file' => 'target.model_file_required']);
        }
        $size = (int) ($file['size'] ?? 0);
        if ($file['error'] !== UPLOAD_ERR_OK || $size < 20 || $size > self::MAX_MODEL_BYTES || !is_uploaded_file((string) $file['tmp_name'])) {
            throw new ValidationException(['model_file' => 'target.model_file_invalid']);
        }
        if (!self::isGlb((string) $file['tmp_name'], $size)) {
            throw new ValidationException(['model_file' => 'target.model_file_invalid']);
        }
        return $this->store($file, 'glb', 'model_file');
    }

    public static function isGlb(string $path, int $size): bool
    {
        $head = (string) @file_get_contents($path, false, null, 0, 12);
        $header = strlen($head) === 12 ? unpack('a4magic/Vversion/Vlength', $head) : false;
        return $header !== false && $header['magic'] === 'glTF' && $header['version'] === 2 && $header['length'] === $size;
    }

    private function store(array $file, string $ext, string $field): string
    {
        $dir = base_path('public/uploads');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $rel = 'uploads/' . bin2hex(random_bytes(10)) . '.' . $ext;
        if (!move_uploaded_file($file['tmp_name'], base_path('public/' . $rel))) {
            throw new ValidationException([$field => 'target.model_file_invalid']);
        }
        return $rel;
    }

    public function delete(?string $rel): void
    {
        Uploader::delete($rel);
        if ($rel && is_file(base_path('public/' . $rel))) { // Uploader ignores a failed unlink: say so instead of leaving a silent orphan
            Logger::warning('Could not delete an uploaded file', ['file' => $rel]);
        }
    }
}
