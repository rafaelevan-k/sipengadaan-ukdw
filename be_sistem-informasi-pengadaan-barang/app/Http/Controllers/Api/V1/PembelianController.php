<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexPurchaseRequest;
use App\Http\Resources\PembelianResource;
use App\Services\Procurement\PurchaseMonitoringService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PembelianController extends Controller
{
    public function index(
        IndexPurchaseRequest $request,
        PurchaseMonitoringService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftar($request->validated());

        return PembelianResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
