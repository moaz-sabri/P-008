<?php
declare(strict_types=1);

require_once __DIR__ . '/support.php';

use App\Repositories\{RateLimitRepository, TargetRepository};
use App\Services\{RateLimitedException, RateLimiter, ScanService};
use App\Support\Device;

return [
    'the demo page and a target page render' => function (): void {
        fresh();
        $demo = send(request('GET', '/'));
        assert_same(200, $demo->status);
        assert_true(str_contains($demo->body, 'id="scan-root"'));
        assert_true(str_contains($demo->body, 'https://wa.me/10000000000'));

        makeTarget(makeUser());
        $page = send(request('GET', '/s/abcde23456'));
        assert_same(200, $page->status);
        assert_true(str_contains($page->body, 'data-mind="/uploads/a.mind"'));
        assert_true(str_contains($page->body, 'data-order="/s/abcde23456/order"'));
        assert_true(!str_contains($page->body, '491510000000'), 'the phone number is not in the page');
        assert_same('no-store', $page->headers['Cache-Control']);
        assert_same(404, send(request('GET', '/s/nothere123'))->status);
        assert_same(404, send(request('GET', '/s/nothere123/order'))->status);
    },

    'order redirects to whatsapp with the message' => function (): void {
        fresh();
        makeTarget(makeUser());
        $r = send(request('GET', '/s/abcde23456/order'));
        assert_same(302, $r->status);
        assert_same('https://wa.me/491510000000?text=I%20want%20to%20order%20%26%20pay', $r->headers['Location']);
    },

    'a device may order five times an hour from one link, then waits' => function (): void {
        fresh();
        makeTarget(makeUser());
        for ($i = 0; $i < 5; $i++) {
            assert_same(302, send(request('GET', '/s/abcde23456/order'))->status);
        }
        $blocked = send(request('GET', '/s/abcde23456/order'));
        assert_same(429, $blocked->status);
        assert_true((int) $blocked->headers['Retry-After'] > 0);
        assert_true(str_contains($blocked->body, t('limit.title')));
        // Another device (other browser) is not blocked; opening the page is counted apart from ordering.
        assert_same(302, send(request('GET', '/s/abcde23456/order', server: ['HTTP_USER_AGENT' => 'OtherPhone/2']))->status);
        assert_same(200, send(request('GET', '/s/abcde23456'))->status);
    },

    'limits are per link and reset when the window ends' => function (): void {
        fresh();
        $user = makeUser();
        $one = makeTarget($user);
        $two = makeTarget($user, ['slug' => 'fghjk23456']);
        $clock = new stdClass();
        $clock->now = 5_000_000;
        $scan = new ScanService(new TargetRepository(), new RateLimiter(new RateLimitRepository(), fn (): int => $clock->now));
        for ($i = 0; $i < 5; $i++) {
            $scan->order($one->slug, 'dev1');
        }
        assert_throws(fn () => $scan->order($one->slug, 'dev1'), RateLimitedException::class);
        assert_true($scan->order($two->slug, 'dev1') !== null, 'another link');
        assert_true($scan->order($one->slug, 'dev2') !== null, 'another device');
        $clock->now += 3601;
        assert_true($scan->order($one->slug, 'dev1') !== null, 'after the window');
    },

    'opening one link sixty times an hour is the most' => function (): void {
        fresh();
        $one = makeTarget(makeUser());
        $scan = new ScanService();
        for ($i = 0; $i < 60; $i++) {
            $scan->open($one->slug, 'dev1');
        }
        try {
            $scan->open($one->slug, 'dev1');
            throw new RuntimeException('61st open should be refused');
        } catch (RateLimitedException $e) {
            assert_same('scan', $e->kind);
            assert_true($e->minutes() >= 1 && $e->minutes() <= 60);
        }
    },

    'the device id follows the browser, and the proxy headers only when trusted' => function (): void {
        fresh();
        $a = request('GET', '/', server: ['HTTP_CF_CONNECTING_IP' => '198.51.100.9']);
        $b = request('GET', '/', server: ['HTTP_CF_CONNECTING_IP' => '198.51.100.10']);
        assert_same(Device::id($a), Device::id($b), 'headers are ignored by default');
        assert_same('203.0.113.7', Device::ip($a));
        putenv('TRUSTED_PROXY=true');
        assert_same('198.51.100.9', Device::ip($a));
        assert_true(Device::id($a) !== Device::id($b));
        $spoof = request('GET', '/', server: ['HTTP_X_FORWARDED_FOR' => 'not-an-ip, 1.2.3.4']);
        assert_same('203.0.113.7', Device::ip($spoof), 'garbage falls back to the address');
        putenv('TRUSTED_PROXY=false');
        assert_true(Device::id(request('GET', '/', server: ['HTTP_USER_AGENT' => 'Other'])) !== Device::id(request('GET', '/')));
    },
    'opens and orders are counted per day, and shown on the dashboard' => function (): void {
        fresh();
        $user = makeUser();
        makeTarget($user);
        for ($i = 0; $i < 3; $i++) {
            send(request('GET', '/s/abcde23456'));
        }
        send(request('GET', '/s/abcde23456/order'));
        $row = \App\Core\Database::table('target_stats')->first();
        assert_same(3, (int) $row->scans);
        assert_same(1, (int) $row->orders);
        assert_same(date('Y-m-d'), $row->day);
        signIn($user);
        $dash = send(request('GET', '/targets'));
        assert_true(str_contains($dash->body, 'data-stats'));
        assert_true(str_contains($dash->body, '3'));
        // A refused (limited) visit is not counted.
        for ($i = 0; $i < 6; $i++) {
            send(request('GET', '/s/abcde23456/order'));
        }
        assert_same(5, (int) \App\Core\Database::table('target_stats')->value('orders'));
    },
];
