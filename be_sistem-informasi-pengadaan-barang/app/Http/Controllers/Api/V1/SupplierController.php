<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\UpsertSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SupplierController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return SupplierResource::collection(
            Supplier::query()
                ->withCount('pembelian')
                ->orderBy('supplier_name')
                ->get()
        );
    }

    public function store(UpsertSupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::query()->create($request->validated());
        $supplier->loadCount('pembelian');

        return (new SupplierResource($supplier))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpsertSupplierRequest $request,
        Supplier $supplier
    ): SupplierResource {
        $supplier->update($request->validated());
        $supplier->loadCount('pembelian');

        return new SupplierResource($supplier->refresh()->loadCount('pembelian'));
    }

    public function destroy(Supplier $supplier): JsonResponse
    {
        if ($supplier->pembelian()->exists()) {
            return response()->json([
                'message' => 'Supplier tidak dapat dihapus karena sudah digunakan pada transaksi pembelian.',
            ], 409);
        }

        $code = $supplier->kodeSupplier();

        try {
            $supplier->delete();
        } catch (QueryException) {
            return response()->json([
                'message' => 'Supplier tidak dapat dihapus karena masih direferensikan oleh data lain.',
            ], 409);
        }

        return response()->json([
            'message' => "Supplier {$code} berhasil dihapus.",
        ]);
    }
}
