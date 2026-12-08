<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\{HttpException, Request, Response, Session};
use App\Services\{AuthException, AuthService, TargetService, ValidationException};
use App\Support\{Action, UploadLimits};

final class TargetController
{
    public function __construct(private readonly TargetService $targets = new TargetService())
    {
    }

    public function index(Request $r): Response
    {
        $uid = (int) $r->attributes['user']->id;
        $list = $this->targets->list($uid);
        return Response::view('targets/index', ['targets' => $list, 'stats' => $this->targets->stats($list), 'can_create' => $this->targets->canCreate($uid)]);
    }

    public function create(Request $r): Response
    {
        if (!$this->targets->canCreate((int) $r->attributes['user']->id)) {
            Session::flash(t('target.limit_reached'), 'danger');
            return Response::redirect('/targets');
        }
        return Response::view('targets/form', ['target' => null, 'old' => [], 'errors' => [], 'action_types' => Action::TYPES, 'max_upload' => UploadLimits::bytes()]);
    }

    /** Called by fetch() from the form (it adds the compiled target as `mind`): answers JSON. */
    public function store(Request $r): Response
    {
        try {
            $target = $this->targets->create((int) $r->attributes['user']->id, $r->post, $r->files);
        } catch (ValidationException $e) {
            return Response::error('validation', $this->message($e), 422, ['fields' => array_map('t', $e->errors)]);
        }
        Session::flash(t('target.created'));
        return Response::ok(['redirect' => url('/targets'), 'slug' => $target->slug], 201);
    }

    public function edit(Request $r, string $id): Response
    {
        return Response::view('targets/form', ['target' => $this->owned($r, $id), 'old' => [], 'errors' => [], 'action_types' => Action::TYPES, 'max_upload' => UploadLimits::bytes()]);
    }

    public function update(Request $r, string $id): Response
    {
        $target = $this->owned($r, $id);
        try {
            $this->targets->update((int) $target->id, (int) $target->user_id, $r->post, $r->files);
        } catch (ValidationException $e) {
            if ($r->wantsJson()) {
                return Response::error('validation', $this->message($e), 422, ['fields' => array_map('t', $e->errors)]);
            }
            return Response::view('targets/form', ['target' => $target, 'old' => $r->post, 'errors' => array_map('t', $e->errors), 'action_types' => Action::TYPES, 'max_upload' => UploadLimits::bytes()], 422);
        }
        Session::flash(t('target.saved'));
        return $r->wantsJson() ? Response::ok(['redirect' => url('/targets')]) : Response::redirect('/targets');
    }

    public function delete(Request $r, string $id): Response
    {
        $target = $this->owned($r, $id);
        // Deleting is final: confirm with TAM that this session is still valid right now.
        try {
            (new AuthService())->requireLiveSession($r->attributes['user']);
        } catch (AuthException $e) {
            Session::flash(t('login.' . $e->reason), 'danger');
            return Response::redirect($e->reason === 'expired' ? '/login' : '/targets');
        }
        $this->targets->delete((int) $target->id, (int) $target->user_id);
        Session::flash(t('target.deleted'));
        return Response::redirect('/targets');
    }

    private function owned(Request $r, string $id): \App\Models\Target
    {
        return $this->targets->find((int) $id, (int) $r->attributes['user']->id) ?? throw new HttpException('not_found', 404);
    }

    private function message(ValidationException $e): string
    {
        return t((string) array_values($e->errors)[0]);
    }
}
