<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

final class UserRepository
{
    public function find(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }

    public function create(string $email, string $hash): User
    {
        return User::query()->create(['email' => $email, 'password_hash' => $hash, 'created_at' => date('Y-m-d H:i:s')]);
    }

    public function setPassword(int $id, string $hash): void
    {
        User::query()->whereKey($id)->update(['password_hash' => $hash]);
    }
}
