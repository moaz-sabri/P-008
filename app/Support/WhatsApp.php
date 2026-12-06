<?php
declare(strict_types=1);

namespace App\Support;

final class WhatsApp
{
    /** Digits only: "+49 (151) 000-000" → "49151000000" ; null when it is not a plausible number (8–15 digits). */
    public static function normalize(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        $digits = preg_replace('/^00/', '', $digits) ?? '';
        return strlen($digits) >= 8 && strlen($digits) <= 15 ? $digits : null;
    }

    public static function url(string $phone, string $text): string
    {
        return 'https://wa.me/' . preg_replace('/\D+/', '', $phone) . '?text=' . rawurlencode($text);
    }
}
