<?php

namespace App\Http\Resources;

use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AuthenticatedUserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $role = $this->role;
        $roleCode = $role?->code();

        return [
            'user_id' => $this->user_id,
            'name' => $this->user_name,
            'nik' => $this->nik,
            'email' => $this->email,
            'unit' => $this->unit_pemohon,
            'role' => $role?->role_name,
            'role_code' => $roleCode,
            'permissions' => $role?->permissions() ?? [],
            'home_path' => $this->homePath($roleCode),
        ];
    }

    private function homePath(?string $roleCode): string
    {
        return match ($roleCode) {
            Role::UNIT_PEMOHON => '/unit-pemohon/dashboard',
            Role::UNIT_KRT => '/krt/dashboard',
            Role::UNIT_LOGISTIK_INVENTARIS => '/biro2/logistik/dashboard',
            Role::UNIT_KASIR => '/biro2/kasir/dashboard',
            Role::WAKIL_REKTOR_2 => '/wr2/dashboard',
            default => '/biro2/kepala/dashboard',
        };
    }
}
