<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Target;
use App\Core\Logger;
use App\Repositories\{StatsRepository, TargetRepository};
use App\Support\WhatsApp;

/** The public side of a target: opening its page and tapping order, each limited per device and link. */
final class ScanService
{
    public function __construct(
        private readonly TargetRepository $targets = new TargetRepository(),
        private readonly RateLimiter $limiter = new RateLimiter(),
        private readonly StatsRepository $stats = new StatsRepository(),
    ) {
    }

    /** @throws RateLimitedException */
    public function open(string $slug, string $device): ?Target
    {
        $target = $this->targets->findBySlug($slug);
        if ($target !== null) {
            $this->limit('scan', $target, $device);
            $this->count($target, 'scans');
        }
        return $target;
    }

    /** @return string|null the WhatsApp URL, null when the link does not exist @throws RateLimitedException */
    public function order(string $slug, string $device): ?string
    {
        $target = $this->targets->findBySlug($slug);
        if ($target === null || !$target->order_enabled) {
            return null;
        }
        $this->limit('order', $target, $device);
        $this->count($target, 'orders');
        return WhatsApp::url($target->phone, $target->order_text);
    }

    /** Statistics never break a visit: a failure is logged and the visitor carries on. */
    private function count(Target $target, string $column): void
    {
        try {
            $this->stats->add((int) $target->id, $column, date('Y-m-d'));
        } catch (\Throwable $e) {
            Logger::exception($e);
        }
    }

    private function limit(string $kind, Target $target, string $device): void
    {
        [$max, $window] = (array) config('app.limits.' . $kind);
        $bucket = $kind . ':' . $target->id . ':' . $device;
        if (!$this->limiter->attempt($bucket, $max, $window)) {
            throw new RateLimitedException($kind, $this->limiter->secondsLeft($bucket));
        }
    }
}
