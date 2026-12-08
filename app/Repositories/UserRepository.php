<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

/** Accounts live in TAM; this table keeps the TAM id, name, plan key and the TAM session. */
final class UserRepository
{
    public function find(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findByTamUid(string $tamUid): ?User
    {
        return User::query()->where('tam_uid', $tamUid)->first();
    }

    public function createFromTam(string $tamUid, string $name, string $plan): User
    {
        return User::query()->create([
            'tam_uid' => $tamUid, 'email' => $tamUid, 'password_hash' => '', 'name' => $name, 'plan' => $plan,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array{refresh:?string,checked_at:int} */
    public function tamSession(int $id): array
    {
        $row = User::query()->find($id, ['tam_refresh', 'tam_checked_at']);
        return ['refresh' => $row?->getAttribute('tam_refresh') ?: null, 'checked_at' => (int) ($row?->getAttribute('tam_checked_at') ?? 0)];
    }

    public function saveTamSession(int $id, ?string $refresh, ?string $name = null, ?string $plan = null): void
    {
        $data = ['tam_refresh' => $refresh, 'tam_checked_at' => time()];
        if ($name !== null && $name !== '') {
            $data['name'] = $name;
        }
        if ($plan !== null && $plan !== '') {
            $data['plan'] = $plan;
        }
        User::query()->whereKey($id)->update($data);
    }

    /** Only one request renews: refresh tokens rotate, a second renewal would end a valid session. */
    public function claimRenewal(int $id, int $seenCheckedAt): bool
    {
        return User::query()->whereKey($id)->where('tam_checked_at', $seenCheckedAt)->update(['tam_checked_at' => time()]) === 1;
    }
}
