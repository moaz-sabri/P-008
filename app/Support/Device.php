<?php
declare(strict_types=1);

namespace App\Support;

use App\Core\Request;

/** An anonymous id of the visitor's device: network address + browser, hashed with APP_KEY (no raw IP is stored). */
final class Device
{
    public static function id(Request $r): string
    {
        return substr(hash_hmac('sha256', self::ip($r) . '|' . (string) $r->header('User-Agent'), (string) env('APP_KEY', '')), 0, 32);
    }

    /** Behind a trusted proxy (TRUSTED_PROXY=true: Cloudflare, a tunnel, a load balancer) the real address is in a header. */
    public static function ip(Request $r): string
    {
        if (env('TRUSTED_PROXY', 'false') === 'true') {
            foreach (['CF-Connecting-IP', 'X-Real-IP', 'X-Forwarded-For'] as $name) {
                $ip = trim(explode(',', (string) $r->header($name))[0]);
                if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }
        return $r->ip();
    }
}
