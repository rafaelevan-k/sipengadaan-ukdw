<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\ConfirmDistributionReceiptRequest;
use App\Http\Requests\Procurement\IndexDistributionRequest;
use App\Http\Requests\Procurement\UpdateDistributionStatusRequest;
use App\Http\Resources\DistribusiBarangResource;
use App\Models\DistribusiBarang;
use App\Services\Procurement\DistributionMonitoringService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DistribusiBarangController extends Controller
{
    public function index(
        IndexDistributionRequest $request,
        DistributionMonitoringService $service
    ): AnonymousResourceCollection|JsonResponse {
        try {
            $payload = $service->daftar($request->validated());

            return DistribusiBarangResource::collection($payload['items'])->additional([
                'meta' => $payload['meta'],
            ]);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }

    public function confirmReceipt(
        ConfirmDistributionReceiptRequest $request,
        DistribusiBarang $distribusiBarang,
        DistributionMonitoringService $service,
    ): DistribusiBarangResource|JsonResponse {
        try {
            return new DistribusiBarangResource(
                $service->confirmReceipt($distribusiBarang, $request->validated())
            );
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }

    public function updateStatus(
        UpdateDistributionStatusRequest $request,
        DistribusiBarang $distribusiBarang,
        DistributionMonitoringService $service,
    ): DistribusiBarangResource|JsonResponse {
        try {
            return new DistribusiBarangResource(
                $service->updateStatus($distribusiBarang, (string) $request->validated('status'))
            );
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }
}
