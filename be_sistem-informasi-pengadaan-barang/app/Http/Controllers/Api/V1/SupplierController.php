<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Supplier\UpsertSupplierRequest;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use App\Services\Audit\AuditLogService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class SupplierController extends Controller
{
    public function __construct(
        private readonly AuditLogService $auditLog
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return SupplierResource::collection(
            Supplier::query()
                ->withCount('pembelian')
                ->orderBy('supplier_name')
                ->get()
        );
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'data' => Supplier::query()
                ->orderBy('supplier_name')
                ->get(['supplier_id', 'supplier_name', 'jenis_barang'])
                ->map(fn (Supplier $supplier): array => [
                    'supplier_id' => $supplier->supplier_id,
                    'supplier_name' => $supplier->supplier_name,
                    'jenis_barang' => $supplier->jenis_barang,
                ])
                ->values()
                ->all(),
        ]);
    }

    public function store(UpsertSupplierRequest $request): JsonResponse
    {
        $supplier = Supplier::query()->create($request->validated());
        $this->auditLog->record([
            'actor_name' => 'Biro 2',
            'actor_role' => 'Unit Logistik & Inventaris',
            'module' => 'supplier',
            'action' => 'create',
            'action_label' => 'menambahkan supplier baru',
            'reference' => $supplier->kodeSupplier(),
            'description' => $supplier->kodeSupplier().' → '.$supplier->supplier_name,
        ]);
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
        $this->auditLog->record([
            'actor_name' => 'Biro 2',
            'actor_role' => 'Unit Logistik & Inventaris',
            'module' => 'supplier',
            'action' => 'update',
            'action_label' => 'memperbarui data supplier',
            'reference' => $supplier->kodeSupplier(),
            'description' => $supplier->kodeSupplier().' → '.$supplier->supplier_name,
        ]);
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
            $this->auditLog->record([
                'actor_name' => 'Biro 2',
                'actor_role' => 'Unit Logistik & Inventaris',
                'module' => 'supplier',
                'action' => 'delete',
                'action_label' => 'menghapus supplier',
                'reference' => $code,
                'description' => $code.' → supplier dihapus',
            ]);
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
