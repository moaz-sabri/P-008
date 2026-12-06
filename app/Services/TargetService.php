<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Target;
use App\Repositories\TargetRepository;
use App\Support\WhatsApp;

final class TargetService
{
    public const MODELS = ['burger', 'badge'];

    public function __construct(
        private readonly TargetRepository $targets = new TargetRepository(),
        private readonly TargetFiles $files = new TargetFiles(),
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
     * @param array{image?:array, mind?:array} $files the uploaded $_FILES entries
     * @throws ValidationException
     */
    public function create(int $userId, array $input, array $files): Target
    {
        if (!$this->canCreate($userId)) {
            throw new ValidationException(['name' => 'target.limit_reached']);
        }
        $data = $this->clean($input);
        $image = $this->files->image($files['image'] ?? []);
        try {
            $mind = $this->files->mind($files['mind'] ?? []);
        } catch (ValidationException $e) {
            $this->files->delete($image);
            throw $e;
        }
        try {
            return $this->targets->create($data + ['user_id' => $userId, 'slug' => $this->newSlug(), 'image_path' => $image, 'mind_path' => $mind]);
        } catch (\Throwable $e) {
            $this->files->delete($image);
            $this->files->delete($mind);
            throw $e;
        }
    }

    /** @throws ValidationException */
    public function update(int $id, int $userId, array $input): ?Target
    {
        $target = $this->targets->findForUser($id, $userId);
        if ($target === null) {
            return null;
        }
        $this->targets->update($id, $this->clean($input));
        return $this->targets->findForUser($id, $userId);
    }

    public function delete(int $id, int $userId): bool
    {
        $target = $this->targets->findForUser($id, $userId);
        if ($target === null) {
            return false;
        }
        $this->targets->delete($id);
        $this->files->delete($target->image_path);
        $this->files->delete($target->mind_path);
        return true;
    }

    /** @return array{name:string,greeting:string,model:string,phone:string,order_text:string} @throws ValidationException */
    private function clean(array $input): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $greeting = trim((string) ($input['greeting'] ?? ''));
        $model = (string) ($input['model'] ?? '');
        $phone = WhatsApp::normalize((string) ($input['phone'] ?? ''));
        $text = trim((string) ($input['order_text'] ?? ''));
        $errors = [];
        if ($name === '' || mb_strlen($name) > 100) {
            $errors['name'] = 'target.name_required';
        }
        if ($greeting === '' || mb_strlen($greeting) > 30) {
            $errors['greeting'] = 'target.greeting_required';
        }
        if (!in_array($model, self::MODELS, true)) {
            $errors['model'] = 'target.model_invalid';
        }
        if ($phone === null) {
            $errors['phone'] = 'target.phone_invalid';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return ['name' => $name, 'greeting' => $greeting, 'model' => $model, 'phone' => (string) $phone,
            'order_text' => mb_substr($text !== '' ? $text : t('scan.orderText'), 0, 200)];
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
