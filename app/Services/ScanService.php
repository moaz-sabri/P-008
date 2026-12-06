<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Target;
use App\Repositories\TargetRepository;
use App\Support\WhatsApp;

/** The public side of a target: opening its page and tapping order, each limited per device and link. */
final class ScanService
{
    public function __construct(
        private readonly TargetRepository $targets = new TargetRepository(),
        private readonly RateLimiter $limiter = new RateLimiter(),
    ) {
    }

    /** @throws RateLimitedException */
    public function open(string $slug, string $device): ?Target
    {
        $target = $this->targets->findBySlug($slug);
        if ($target !== null) {
            $this->limit('scan', $target, $device);
        }
        return $target;
    }

    /** @return string|null the WhatsApp URL, null when the link does not exist @throws RateLimitedException */
    public function order(string $slug, string $device): ?string
    {
        $target = $this->targets->findBySlug($slug);
        if ($target === null) {
            return null;
        }
        $this->limit('order', $target, $device);
        return WhatsApp::url($target->phone, $target->order_text);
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
