<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{HttpException, Request, Response};
use App\Services\{RateLimitedException, ScanService};
use App\Support\{Device, WhatsApp};

/** The public pages: the demo experience, and the experience of one target (/s/{slug}). */
final class HomeController
{
    private const PER_PAGE = 24;

    public function __construct(private readonly ScanService $scan = new ScanService())
    {
    }

    /** Explore: the targets whose owners made them public. */
    public function index(Request $r): Response
    {
        $page = max(1, (int) ($r->query['page'] ?? 1));
        return Response::view('pages/explore', ['page' => $page] + $this->scan->explore($page, self::PER_PAGE));
    }

    public function demo(Request $r): Response
    {
        return Response::view('pages/scan', [
            'scan' => [
                'target' => asset('demo/target.png'), 'mind' => '', 'model' => 'burger', 'model_url' => '', 'greeting' => t('scan.overlay'),
                'action' => WhatsApp::url((string) config('app.demo.phone'), t('scan.orderText')), 'action_label' => t('scan.order'),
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
        $action = $target->action();
        return Response::view('pages/scan', [
            'scan' => [
                'target' => url($target->image_path), 'mind' => url($target->mind_path), 'model' => $target->model, 'greeting' => $target->greeting,
                'model_url' => $target->model === 'file' && $target->model_path ? url($target->model_path) : '',
                'action' => $target->hasAction() ? url('/s/' . $target->slug . '/go') : '',
                'action_label' => $action['label'] !== '' ? $action['label'] : t('action.label.' . $action['type']),
            ],
            'private_link' => true,
        ])->withHeader('Cache-Control', 'no-store');
    }

    /** The button: a redirect (WhatsApp, call, link...) or a contact card to download. */
    public function go(Request $r, string $slug): Response
    {
        try {
            $to = $this->scan->go($slug, Device::id($r)) ?? throw new HttpException('not_found', 404);
        } catch (RateLimitedException $e) {
            return $this->limited($e);
        }
        if ($to['kind'] === 'vcard') {
            return (new Response($to['value'], 200, ['Content-Type' => 'text/vcard; charset=utf-8', 'Content-Disposition' => 'attachment; filename="contact.vcf"']))
                ->withHeader('Cache-Control', 'no-store');
        }
        return Response::redirect($to['value'])->withHeader('Cache-Control', 'no-store');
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
