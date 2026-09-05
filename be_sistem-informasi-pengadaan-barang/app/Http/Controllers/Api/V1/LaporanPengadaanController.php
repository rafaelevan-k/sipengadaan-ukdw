<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexProcurementReportRequest;
use App\Http\Resources\ProcurementReportResource;
use App\Services\Procurement\ProcurementReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class LaporanPengadaanController extends Controller
{
    public function index(
        IndexProcurementReportRequest $request,
        ProcurementReportService $service
    ): AnonymousResourceCollection {
        $payload = $service->laporan($request->validated());

        return ProcurementReportResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
