<?php
declare(strict_types=1);

namespace App\Support;

/** What this server accepts in one upload request (the smaller of PHP's two limits), so the form can say so before sending. */
final class UploadLimits
{
    public static function bytes(): int
    {
        $limits = array_filter([self::toBytes((string) ini_get('upload_max_filesize')), self::toBytes((string) ini_get('post_max_size'))]);
        return $limits ? min($limits) : 0; // 0 = no limit known
    }

    public static function toBytes(string $value): int
    {
        $value = trim($value);
        $n = (int) $value;
        return match (strtolower(substr($value, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
    }
}
