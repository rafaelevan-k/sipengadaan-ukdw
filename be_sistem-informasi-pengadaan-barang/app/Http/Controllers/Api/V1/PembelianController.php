<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexPurchaseRequest;
use App\Http\Requests\Procurement\UpsertPurchaseRequest;
use App\Http\Resources\PembelianResource;
use App\Models\Pembelian;
use App\Models\Role;
use App\Services\Procurement\PurchaseMonitoringService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PembelianController extends Controller
{
    public function index(
        IndexPurchaseRequest $request,
        PurchaseMonitoringService $service
    ): AnonymousResourceCollection {
        $filters = $request->validated();

        // Invoice selectors only receive eligible purchases, without requests
        // available for PO creation. This also applies to the cashier's list.
        if ($request->routeIs('api.v1.invoice.pembelian-options')
            || $request->user()?->role?->code() === Role::UNIT_KASIR) {
            $filters['for_invoice'] = true;
        }

        $payload = $service->daftar($filters);

        return PembelianResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }

    public function store(
        UpsertPurchaseRequest $request,
        PurchaseMonitoringService $service
    ): JsonResponse {
        try {
            $purchase = $service->create($request->validated());

            return (new PembelianResource($service->purchaseData($purchase)))
                ->response()
                ->setStatusCode(201);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function update(
        UpsertPurchaseRequest $request,
        Pembelian $pembelian,
        PurchaseMonitoringService $service
    ): JsonResponse {
        try {
            $updated = $service->update($pembelian, $request->validated());

            return (new PembelianResource($service->purchaseData($updated)))->response();
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function destroy(
        Pembelian $pembelian,
        PurchaseMonitoringService $service
    ): JsonResponse {
        try {
            $reference = sprintf(
                'PBL-%s-%04d',
                $pembelian->tgl_pesan?->format('Y') ?? now()->format('Y'),
                $pembelian->pembelian_id
            );
            $service->delete($pembelian);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        } catch (QueryException) {
            return response()->json([
                'message' => 'PO tidak dapat dihapus karena masih direferensikan oleh data lain.',
            ], 409);
        }

        return response()->json([
            'message' => "PO {$reference} berhasil dihapus.",
        ]);
    }
}
