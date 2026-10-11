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
            'name' => $this->email,
            'email' => $this->email,
            'unit' => $this->unit_pemohon,
            'role' => $role?->role_name,
            'role_code' => $roleCode,
            'permissions' => $role?->permissions() ?? [],
            'home_path' => $this->password_reset_required ? '/auth/ganti-kata-sandi' : $this->homePath($roleCode),
            'password_reset_required' => (bool) $this->password_reset_required,
            'has_signature' => $this->tanda_tangan_file !== null,
            'signature_url' => $this->tanda_tangan_file !== null
                ? '/api/v1/auth/signature'
                : null,
            'signature_updated_at' => $this->tanda_tangan_diperbarui_pada?->toIso8601String(),
        ];
    }

    private function homePath(?string $roleCode): string
    {
        return match ($roleCode) {
            Role::SUPER_ADMIN => '/super-admin/kontrol-akun',
            Role::UNIT_PEMOHON => '/unit-pemohon/ajukan-pengadaan',
            Role::UNIT_KRT => '/krt/laporan-masuk',
            Role::UNIT_LOGISTIK_INVENTARIS => '/biro2/logistik/pengajuan-masuk',
            Role::UNIT_KASIR => '/biro2/kasir/dashboard',
            Role::WAKIL_REKTOR_2 => '/wr2/dashboard',
            default => '/biro2/kepala/dashboard',
        };
    }
}
