<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Target;
use App\Repositories\{StatsRepository, TargetRepository};
use App\Support\WhatsApp;

final class TargetService
{
    /** burger / badge are drawn in code; file is a .glb uploaded by the owner. */
    public const MODELS = ['burger', 'badge', 'file'];

    public function __construct(
        private readonly TargetRepository $targets = new TargetRepository(),
        private readonly TargetFiles $files = new TargetFiles(),
    private readonly StatsRepository $stats = new StatsRepository(),
    ) {
    }

    /** @return list<Target> */
    public function list(int $userId): array
    {
        return $this->targets->forUser($userId);
    }

    public function canCreate(int $userId): bool
    {
        return $this->targets->countForUser($userId) < (int) config('app.max_targets', 5);
    }

    public function find(int $id, int $userId): ?Target
    {
        return $this->targets->findForUser($id, $userId);
    }

    /**
     * @param array{image?:array, mind?:array, model_file?:array} $files the uploaded $_FILES entries
     * @throws ValidationException
     */
    public function create(int $userId, array $input, array $files): Target
    {
        if (!$this->canCreate($userId)) {
            throw new ValidationException(['name' => 'target.limit_reached']);
        }
        $data = $this->clean($input);
        $stored = [];
        try {
            $stored['image_path'] = $this->files->image($files['image'] ?? []);
            $stored['mind_path'] = $this->files->mind($files['mind'] ?? []);
            $stored['model_path'] = $data['model'] === 'file' ? $this->files->model($files['model_file'] ?? []) : null;
            return $this->targets->create($data + $stored + ['user_id' => $userId, 'slug' => $this->newSlug()]);
        } catch (\Throwable $e) {
            array_map($this->files->delete(...), $stored);
            throw $e;
        }
    }

    /** @throws ValidationException */
    public function update(int $id, int $userId, array $input, array $files = []): ?Target
    {
        $target = $this->targets->findForUser($id, $userId);
        if ($target === null) {
            return null;
        }
        $data = $this->clean($input);
        $newModel = null;
        if ($data['model'] === 'file') {
            $uploaded = ($files['model_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            // Keeping the current file is fine; choosing "file" with none at all is not.
            $newModel = $uploaded || $target->model_path === null ? $this->files->model($files['model_file'] ?? []) : null;
            $data['model_path'] = $newModel ?? $target->model_path;
        } else {
            $data['model_path'] = null;
        }
        try {
            $this->targets->update($id, $data);
        } catch (\Throwable $e) {
            $this->files->delete($newModel);
            throw $e;
        }
        if ($data['model_path'] !== $target->model_path) {
            $this->files->delete($target->model_path); // replaced or no longer used
        }
        return $this->targets->findForUser($id, $userId);
    }

    /**
     * @param list<Target> $targets
     * @return array<int,array{scans:int,orders:int,week_scans:int,week_orders:int}> by target id
     */
    public function stats(array $targets): array
    {
        return $this->stats->totals(array_map(static fn (Target $t): int => (int) $t->id, $targets), date('Y-m-d', strtotime('-6 days')));
    }

    public function delete(int $id, int $userId): bool
    {
        $target = $this->targets->findForUser($id, $userId);
        if ($target === null) {
            return false;
        }
        $this->targets->delete($id);
        $this->stats->deleteFor($id);
        $this->files->delete($target->image_path);
        $this->files->delete($target->mind_path);
        $this->files->delete($target->model_path);
        return true;
    }

    /** @return array{name:string,greeting:string,model:string,order_enabled:int,phone:string,order_text:string} @throws ValidationException */
    private function clean(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $greeting = trim((string) ($input['greeting'] ?? ''));
        $model = (string) ($input['model'] ?? '');
        $orderEnabled = !empty($input['order_enabled']);
        $phone = WhatsApp::normalize((string) ($input['phone'] ?? ''));
        $text = trim((string) ($input['order_text'] ?? ''));
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'target.name_required';
        }
        if (mb_strlen($greeting) > 30) { // empty is allowed: no text above the image
            $errors['greeting'] = 'target.greeting_long';
        }
        if (!in_array($model, self::MODELS, true)) {
            $errors['model'] = 'target.model_invalid';
        }
        if ($orderEnabled && $phone === null) {
            $errors['phone'] = 'target.phone_invalid';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return ['name' => $name, 'greeting' => $greeting, 'model' => $model, 'order_enabled' => $orderEnabled ? 1 : 0,
            'phone' => (string) $phone, 'order_text' => mb_substr($text !== '' ? $text : t('scan.orderText'), 0, 200)];
    }

    private function newSlug(): string
    {
        $alphabet = 'abcdefghijkmnpqrstuvwxyz23456789';
        do {
            $slug = '';
            for ($i = 0; $i < 10; $i++) {
                $slug .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while ($this->targets->slugExists($slug));
        return $slug;
    }
}
