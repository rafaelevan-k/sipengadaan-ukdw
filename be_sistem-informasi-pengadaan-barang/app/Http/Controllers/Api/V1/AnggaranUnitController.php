<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Anggaran\UpsertAnggaranUnitRequest;
use App\Http\Resources\AnggaranUnitResource;
use App\Models\AnggaranUnit;
use App\Services\Audit\AuditLogService;
use App\Services\Procurement\AnggaranUnitMetricsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnggaranUnitController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog,
        private readonly AnggaranUnitMetricsService $metrics
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $budgets = AnggaranUnit::query()
            ->when(
                isset($validated['tahun']),
                fn ($query) => $query->where('tahun_anggaran', $validated['tahun'])
            )
            ->orderBy('nama_unit')
            ->get();

        $budgets->each(function (AnggaranUnit $budget): void {
            $this->metrics->sync($budget);
        });

        return AnggaranUnitResource::collection($budgets);
    }

    public function store(
        UpsertAnggaranUnitRequest $request
    ): JsonResponse
    {
        $budget = AnggaranUnit::query()->create([
            ...$request->validated(),
            'total_permohonan' => 0,
            'total_disetujui' => 0,
            'realisasi_pembelian' => 0,
        ]);
        $this->metrics->sync($budget);
        $this->auditLog->record([
            'actor_name' => 'Biro 2',
            'actor_role' => 'Kepala Biro 2',
            'module' => 'anggaran',
            'action' => 'create',
            'action_label' => 'menambahkan anggaran unit',
            'reference' => $budget->nama_unit.'-'.$budget->tahun_anggaran,
            'description' => $budget->nama_unit.' → tahun anggaran '.$budget->tahun_anggaran,
        ]);

        return (new AnggaranUnitResource($budget))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpsertAnggaranUnitRequest $request,
        AnggaranUnit $anggaranUnit
    ): AnggaranUnitResource {
        $anggaranUnit->update($request->validated());
        $this->metrics->sync($anggaranUnit);
        $this->auditLog->record([
            'actor_name' => 'Biro 2',
            'actor_role' => 'Kepala Biro 2',
            'module' => 'anggaran',
            'action' => 'update',
            'action_label' => 'memperbarui anggaran unit',
            'reference' => $anggaranUnit->nama_unit.'-'.$anggaranUnit->tahun_anggaran,
            'description' => $anggaranUnit->nama_unit.' → anggaran diperbarui',
        ]);

        return new AnggaranUnitResource($anggaranUnit->refresh());
    }
}
