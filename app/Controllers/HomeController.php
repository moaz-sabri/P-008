<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{HttpException, Request, Response};
use App\Services\{RateLimitedException, ScanService};
use App\Support\{Device, WhatsApp};

/** The public pages: the demo experience, and the experience of one target (/s/{slug}). */
final class HomeController
{
    public function __construct(private readonly ScanService $scan = new ScanService())
    {
    }

    public function index(Request $r): Response
    {
        return Response::view('pages/scan', [
            'scan' => [
                'target' => asset('demo/target.png'), 'mind' => '', 'model' => 'burger', 'model_url' => '', 'greeting' => t('scan.overlay'),
                'order' => WhatsApp::url((string) config('app.demo.phone'), t('scan.orderText')),
            ],
            'private_link' => false,
        ]);
    }

    public function show(Request $r, string $slug): Response
    {
        try {
            $target = $this->scan->open($slug, Device::id($r)) ?? throw new HttpException('not_found', 404);
        } catch (RateLimitedException $e) {
            return $this->limited($e);
        }
        return Response::view('pages/scan', [
            'scan' => [
                'target' => url($target->image_path), 'mind' => url($target->mind_path), 'model' => $target->model, 'greeting' => $target->greeting,
                'model_url' => $target->model === 'file' && $target->model_path ? url($target->model_path) : '',
                'order' => $target->order_enabled ? url('/s/' . $target->slug . '/order') : '',
            ],
            'private_link' => true,
        ])->withHeader('Cache-Control', 'no-store');
    }

    public function order(Request $r, string $slug): Response
    {
        try {
            $to = $this->scan->order($slug, Device::id($r)) ?? throw new HttpException('not_found', 404);
        } catch (RateLimitedException $e) {
            return $this->limited($e);
        }
        return Response::redirect($to)->withHeader('Cache-Control', 'no-store');
    }

    public function health(Request $r): Response
    {
        return Response::ok(['time' => date('c')]);
    }

    private function limited(RateLimitedException $e): Response
    {
        return Response::view('pages/limit', ['kind' => $e->kind, 'minutes' => $e->minutes()], 429)
            ->withHeader('Retry-After', (string) $e->seconds)->withHeader('Cache-Control', 'no-store');
    }
}
