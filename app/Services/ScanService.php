<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Target;
use App\Core\Logger;
use App\Repositories\{StatsRepository, TargetRepository};
use App\Support\Action;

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

    /**
     * What the visitor gets when tapping the button; null when the link or the button does not exist.
     * @return array{kind:string,value:string}|null @throws RateLimitedException
     */
    public function go(string $slug, string $device): ?array
    {
        $target = $this->targets->findBySlug($slug);
        if ($target === null || !$target->hasAction()) {
            return null;
        }
        $this->limit('order', $target, $device);
        $this->count($target, 'orders');
        $action = $target->action();
        return Action::resolve($action['type'], $action['data']);
    }

    /** @return array{targets:list<Target>,pages:int} one page of the public targets */
    public function explore(int $page, int $perPage): array
    {
        return ['targets' => $this->targets->publicPage($page, $perPage), 'pages' => max(1, (int) ceil($this->targets->publicCount() / $perPage))];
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
