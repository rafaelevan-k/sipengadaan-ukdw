<?php

namespace App\Services\SuperAdmin;

use App\Models\Role;
use App\Models\User;

class DirectoryService
{
    public function directory(): array
    {
        return [
            'accounts' => User::query()->with('role')
                ->orderBy('email')->get(['user_id', 'role_id', 'email', 'unit_id', 'password_reset_required', 'password_reset_at'])
                ->map(fn (User $account): array => $this->account($account))->all(),
            'units' => Role::query()->unit()->orderBy('urutan')->orderBy('role_name')->get()
                ->map(fn (Role $unit): array => [
                    'unit_id' => $unit->role_id,
                    'code' => $unit->kode_unit,
                    'name' => $unit->role_name,
                    'status' => $unit->aktif ? 'active' : 'merged',
                    'merged_into_id' => $unit->merged_into_id,
                ])->all(),
        ];
    }

    public function account(User $account): array
    {
        $account->loadMissing('role');

        return [
            'user_id' => $account->user_id,
            'name' => $account->email,
            'email' => $account->email,
            'role_code' => $account->role?->code() ?? '',
            'role_name' => Role::displayNameFor($account->role?->code() ?? ''),
            'unit_id' => $account->unit_id,
            'password_reset_required' => (bool) $account->password_reset_required,
            'password_reset_at' => $account->password_reset_at?->toIso8601String(),
        ];
    }
}
