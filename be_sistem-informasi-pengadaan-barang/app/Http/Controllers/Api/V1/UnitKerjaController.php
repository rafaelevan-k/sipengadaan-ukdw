<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\JsonResponse;

class UnitKerjaController extends Controller
{
    public function index(): JsonResponse
    {
        $units = Role::query()
            ->unit()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('role_name')
            ->get(['kode_unit', 'role_name'])
            ->map(static fn (Role $unit): array => [
                'code' => $unit->kode_unit,
                'name' => $unit->role_name,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $units]);
    }
}
