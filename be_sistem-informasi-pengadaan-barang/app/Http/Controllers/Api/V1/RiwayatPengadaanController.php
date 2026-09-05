<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexProcurementHistoryRequest;
use App\Http\Resources\ProcurementHistoryResource;
use App\Services\Procurement\ProcurementHistoryService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RiwayatPengadaanController extends Controller
{
    public function index(
        IndexProcurementHistoryRequest $request,
        ProcurementHistoryService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftar($request->validated());

        return ProcurementHistoryResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
