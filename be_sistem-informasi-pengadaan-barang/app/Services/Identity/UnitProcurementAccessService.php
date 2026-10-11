<?php

namespace App\Services\Identity;

use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class UnitProcurementAccessService
{
    /**
     * Scope procurement reads by the historical unit snapshot. Moving an
     * account must not move unrelated historical records into its new unit.
     * Only rows without a snapshot use their author's current membership.
     */
    public function constrain(Builder $query, User $user): Builder
    {
        $family = $this->family($user);

        // WR2 retains its personal requester view. Unmapped legacy accounts
        // retain access to their own records until a catalog unit is assigned.
        if ($family === null) {
            return $query->where($query->getModel()->qualifyColumn('user_id'), $user->user_id);
        }

        $snapshot = $query->getModel()->qualifyColumn('unit_pemohon');
        $author = $query->getModel()->qualifyColumn('user_id');
        $members = User::query()->select('user_id')
            ->where(function (Builder $accounts) use ($family): void {
                $accounts->whereIn('unit_id', $family['ids'])
                    ->orWhere(function (Builder $legacy) use ($family): void {
                        $legacy->whereNull('unit_id')
                            ->whereIn(DB::raw('LOWER(TRIM(unit_pemohon))'), $family['values']);
                    });
            });

        return $query->where(function (Builder $requests) use ($snapshot, $author, $members, $family): void {
            $requests->whereIn(DB::raw('LOWER(TRIM('.$snapshot.'))'), $family['values'])
                ->orWhere(function (Builder $legacy) use ($snapshot, $author, $members): void {
                    $legacy->where(function (Builder $blank) use ($snapshot): void {
                        $blank->whereNull($snapshot)->orWhereRaw('TRIM('.$snapshot.") = ''");
                    })->whereIn($author, $members);
                });
        });
    }

    public function canView(User $user, PermohonanPengadaan $request): bool
    {
        return $this->constrain(PermohonanPengadaan::query(), $user)
            ->whereKey($request->permohonan_id)->exists();
    }

    public function scopeName(User $user): string
    {
        return $this->family($user) === null ? 'saya' : 'unit';
    }

    /** @return array{ids: array<int, int>, values: array<int, string>}|null */
    private function family(User $user): ?array
    {
        if ($user->role?->code() !== Role::UNIT_PEMOHON) {
            return null;
        }

        $units = Role::query()->unit()->get()->keyBy('role_id');
        $value = mb_strtolower(trim((string) $user->unit_pemohon));
        $unit = $user->unit_id !== null
            ? $units->get($user->unit_id)
            : $units->first(fn (Role $candidate): bool => in_array($value, $this->normalise($candidate->unitValues()), true));
        $visited = [];

        while ($unit?->merged_into_id !== null) {
            if (in_array((int) $unit->role_id, $visited, true)) {
                return null;
            }
            $visited[] = (int) $unit->role_id;
            $unit = $units->get($unit->merged_into_id);
        }

        if ($unit === null || ! $unit->aktif) {
            return null;
        }

        $ids = [(int) $unit->role_id];
        do {
            $previousCount = count($ids);
            foreach ($units as $candidate) {
                if (in_array($candidate->merged_into_id, $ids, true)
                    && ! in_array((int) $candidate->role_id, $ids, true)) {
                    $ids[] = (int) $candidate->role_id;
                }
            }
        } while (count($ids) !== $previousCount);

        $values = $units->only($ids)->flatMap(fn (Role $candidate): array => $candidate->unitValues())->all();

        return ['ids' => $ids, 'values' => $this->normalise($values)];
    }

    /** @param array<int, string> $values @return array<int, string> */
    private function normalise(array $values): array
    {
        return array_values(array_unique(array_filter(array_map(
            fn (string $value): string => mb_strtolower(trim($value)), $values
        ))));
    }
}
