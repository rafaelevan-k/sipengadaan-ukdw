<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UnitKerja;
use Illuminate\Http\JsonResponse;

class UnitKerjaController extends Controller
{
    public function index(): JsonResponse
    {
        $units = UnitKerja::query()
            ->aktif()
            ->orderBy('urutan')
            ->orderBy('nama_unit')
            ->get(['kode_unit', 'nama_unit'])
            ->map(static fn (UnitKerja $unit): array => [
                'code' => $unit->kode_unit,
                'name' => $unit->nama_unit,
            ])
            ->values()
            ->all();

        return response()->json(['data' => $units]);
    }
}
