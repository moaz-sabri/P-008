<?php
declare(strict_types=1);

return [
    'name' => 'Scan AR',
    'security' => [
        // The camera view needs blob:/data: (compiled targets, TensorFlow workers) and media from blob:.
        'csp' => "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self' 'wasm-unsafe-eval'; connect-src 'self' blob: data:; worker-src 'self' blob: data:; media-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'",
        'headers' => [
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=()',
            'X-Frame-Options' => 'DENY',
        ],
    ],
    // [attempts, window in seconds]
    'limits' => [
        'login' => [5, 900],        // failed sign-ins per email + device
        'login_ip' => [30, 900],    // failed sign-ins per device, any email
        'scan' => [60, 3600],       // opens of one link by one device
        'order' => [5, 3600],       // order taps on one link by one device
    ],
    'max_targets' => 5,
    'demo' => ['phone' => '10000000000'], // placeholder WhatsApp number of the demo page
];
