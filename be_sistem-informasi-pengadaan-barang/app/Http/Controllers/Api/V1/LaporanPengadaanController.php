<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexProcurementReportRequest;
use App\Http\Resources\ProcurementReportResource;
use App\Services\Procurement\ProcurementReportService;
use Illuminate\Http\Response;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LaporanPengadaanController extends Controller
{
    public function rekapitulasi(
        IndexProcurementReportRequest $request,
        ProcurementReportService $service
    ): JsonResponse {
        $payload = $service->rekapitulasi($request->validated());

        return response()->json(['data' => $payload['items'], 'meta' => $payload['meta']]);
    }

    public function index(
        IndexProcurementReportRequest $request,
        ProcurementReportService $service
    ): AnonymousResourceCollection {
        $payload = $service->laporan($request->validated());

        return ProcurementReportResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }

    public function export(
        IndexProcurementReportRequest $request,
        ProcurementReportService $service
    ): Response {
        $filters = $request->validated();
        $year = (int) ($filters['tahun'] ?? now()->year);
        $scope = collect([
            (! empty($filters['filter_unit']) || ! empty($filters['unit'])) ? 'unit' : null,
            (! empty($filters['filter_kategori']) || ! empty($filters['kategori'])) ? 'kategori' : null,
        ])->filter()->implode('-');
        $filename = 'arsip-pengadaan-'.$year.($scope !== '' ? '-'.$scope : '').'.csv';

        return response($service->exportCsv($filters), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }
}
