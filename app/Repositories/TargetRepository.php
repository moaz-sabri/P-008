<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\Target;

final class TargetRepository
{
    /** @return list<Target> */
    public function forUser(int $userId): array
    {
        return Target::query()->where('user_id', $userId)->orderByDesc('id')->get()->all();
    }

    public function countForUser(int $userId): int
    {
        return Target::query()->where('user_id', $userId)->count();
    }

    public function findForUser(int $id, int $userId): ?Target
    {
        return Target::query()->whereKey($id)->where('user_id', $userId)->first();
    }

    public function findBySlug(string $slug): ?Target
    {
        return Target::query()->where('slug', $slug)->first();
    }

    /** @return list<Target> the public targets for one page of Explore, newest first */
    public function publicPage(int $page, int $perPage): array
    {
        return Target::query()->where('is_public', 1)->orderByDesc('id')->skip(max(0, $page - 1) * $perPage)->take($perPage)->get()->all();
    }

    public function publicCount(): int
    {
        return Target::query()->where('is_public', 1)->count();
    }

    public function slugExists(string $slug): bool
    {
        return Target::query()->where('slug', $slug)->exists();
    }

    public function create(array $data): Target
    {
        return Target::query()->create($data + ['created_at' => date('Y-m-d H:i:s')]);
    }

    public function update(int $id, array $data): void
    {
        Target::query()->whereKey($id)->update($data);
    }

    public function delete(int $id): void
    {
        Target::query()->whereKey($id)->delete();
    }
}
