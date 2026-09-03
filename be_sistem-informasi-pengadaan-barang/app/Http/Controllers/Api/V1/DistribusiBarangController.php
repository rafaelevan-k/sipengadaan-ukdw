<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexDistributionRequest;
use App\Http\Resources\DistribusiBarangResource;
use App\Services\Procurement\DistributionMonitoringService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DistribusiBarangController extends Controller
{
    public function index(
        IndexDistributionRequest $request,
        DistributionMonitoringService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftar($request->validated());

        return DistribusiBarangResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
