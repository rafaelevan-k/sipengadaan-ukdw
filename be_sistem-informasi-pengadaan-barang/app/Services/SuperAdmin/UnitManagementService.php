<?php

namespace App\Services\SuperAdmin;

use App\Models\Role;
use App\Models\User;
use App\Services\Audit\AuditLogService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnitManagementService
{
    public function __construct(private AuditLogService $audit) {}

    public function create(array $input): void
    {
        DB::transaction(function () use ($input): void {
            $catalog = $this->lockCatalog();
            $this->ensureUnique($catalog, $input['name'], $input['code']);
            $unit = new Role;
            $unit->forceFill([
                'role_name' => $input['name'],
                'kode_unit' => $input['code'],
                'access_code' => Role::UNIT_PEMOHON,
                'unit_aliases' => [$input['code'], $input['name']],
                'aktif' => true,
                'urutan' => min(65535, (int) $catalog->max('urutan') + 10),
            ])->save();
            $this->record('Menambah unit '.$unit->role_name, (string) $unit->kode_unit, 'create');
        }, 3);
    }

    public function rename(int $unitId, string $name): void
    {
        DB::transaction(function () use ($unitId, $name): void {
            $catalog = $this->lockCatalog();
            $unit = $this->requireActive($catalog, $unitId);
            $this->ensureUnique($catalog, $name, null, $unitId);
            $previous = $unit->role_name;
            $unit->forceFill([
                'role_name' => $name,
                'unit_aliases' => array_values(array_unique([...$unit->unitValues(), $name])),
            ])->save();
            // Codes, access roles, procurement snapshots and budgets stay stable.
            $this->record('Mengubah nama unit '.$previous.' menjadi '.$name, (string) $unit->kode_unit);
        }, 3);
    }

    public function merge(array $sourceIds, int $targetId): void
    {
        DB::transaction(function () use ($sourceIds, $targetId): void {
            $catalog = $this->lockCatalog();
            $target = $this->requireActive($catalog, $targetId);
            $sources = collect($sourceIds)->map(fn (int $id): Role => $this->requireActive($catalog, $id));
            if ($sources->isEmpty() || in_array($targetId, $sourceIds, true)) {
                throw ValidationException::withMessages(['source_unit_ids' => 'Unit sumber dan tujuan harus berbeda.']);
            }

            $aliases = $sources->flatMap(fn (Role $unit): array => $unit->unitValues())->unique()->all();
            // Include legacy accounts lacking an ID, while preserving every access role.
            $accounts = User::query()->where(function ($query) use ($sourceIds, $aliases): void {
                $query->whereIn('unit_id', $sourceIds)->orWhere(function ($legacy) use ($aliases): void {
                    $legacy->whereNull('unit_id')->whereIn('unit_pemohon', $aliases);
                });
            })->lockForUpdate()->get();
            foreach ($accounts as $account) {
                $account->forceFill(['unit_id' => $targetId, 'unit_pemohon' => $target->kode_unit])->save();
            }

            foreach ($sources as $source) {
                $source->forceFill(['aktif' => false, 'merged_into_id' => $targetId])->save();
            }
            Role::query()->unit()->whereIn('merged_into_id', $sourceIds)->update(['merged_into_id' => $targetId]);
            $this->record(
                'Menggabungkan '.implode(', ', $sources->pluck('kode_unit')->all()).' ke '.$target->kode_unit.'. '.$accounts->count().' akun dipindahkan; role akses dan riwayat dipertahankan.',
                (string) $target->kode_unit,
            );
        }, 3);
    }

    private function lockCatalog(): Collection
    {
        return Role::query()->orderBy('role_id')->lockForUpdate()->get();
    }

    private function requireActive(Collection $catalog, int $unitId): Role
    {
        $unit = $catalog->firstWhere('role_id', $unitId);
        if ($unit === null || $unit->kode_unit === null || ! $unit->aktif || $unit->merged_into_id !== null) {
            throw ValidationException::withMessages(['unit' => 'Unit tidak ditemukan atau sudah digabung.']);
        }

        return $unit;
    }

    private function ensureUnique(Collection $catalog, string $name, ?string $code, ?int $exceptId = null): void
    {
        foreach ($catalog as $unit) {
            if ($unit->role_id === $exceptId) {
                continue;
            }
            $names = array_map(fn (string $value): string => mb_strtolower(trim($value)), $unit->unitValues());
            if (in_array(mb_strtolower($name), $names, true)) {
                throw ValidationException::withMessages(['name' => 'Nama unit sudah digunakan, termasuk nama lama atau unit yang digabung.']);
            }
            if ($code !== null && in_array(mb_strtolower($code), $names, true)) {
                throw ValidationException::withMessages(['code' => 'Kode unit sudah digunakan, termasuk unit yang digabung.']);
            }
        }
    }

    private function record(string $description, string $reference, string $action = 'update'): void
    {
        $this->audit->record(['module' => 'sistem', 'action' => $action, 'action_label' => 'mengelola unit', 'reference' => $reference, 'description' => $description]);
    }
}
