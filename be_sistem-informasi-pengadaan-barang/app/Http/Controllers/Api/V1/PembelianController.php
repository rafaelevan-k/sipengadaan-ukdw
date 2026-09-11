<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexPurchaseRequest;
use App\Http\Resources\PembelianResource;
use App\Models\Role;
use App\Services\Procurement\PurchaseMonitoringService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PembelianController extends Controller
{
    public function index(
        IndexPurchaseRequest $request,
        PurchaseMonitoringService $service
    ): AnonymousResourceCollection {
        $filters = $request->validated();

        // The cashier's purchase field is an invoice source selector. It must
        // only receive real purchases belonging to an approved request.
        if ($request->user()?->role?->code() === Role::UNIT_KASIR) {
            $filters['for_invoice'] = true;
        }

        $payload = $service->daftar($filters);

        return PembelianResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
