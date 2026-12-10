<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\User;

/** Accounts live in MS; this table keeps the MS id, name, plan key and the MS session. */
final class UserRepository
{
    public function find(int $id): ?User
    {
        return User::query()->find($id);
    }

    public function findByMsUid(string $msUid): ?User
    {
        return User::query()->where('ms_uid', $msUid)->first();
    }

    public function createFromMs(string $msUid, string $name, string $plan): User
    {
        return User::query()->create([
            'ms_uid' => $msUid, 'email' => $msUid, 'password_hash' => '', 'name' => $name, 'plan' => $plan,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /** @return array{refresh:?string,checked_at:int} */
    public function msSession(int $id): array
    {
        $row = User::query()->find($id, ['ms_refresh', 'ms_checked_at']);
        return ['refresh' => $row?->getAttribute('ms_refresh') ?: null, 'checked_at' => (int) ($row?->getAttribute('ms_checked_at') ?? 0)];
    }

    public function saveMsSession(int $id, ?string $refresh, ?string $name = null, ?string $plan = null): void
    {
        $data = ['ms_refresh' => $refresh, 'ms_checked_at' => time()];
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
        return User::query()->whereKey($id)->where('ms_checked_at', $seenCheckedAt)->update(['ms_checked_at' => time()]) === 1;
    }
}
