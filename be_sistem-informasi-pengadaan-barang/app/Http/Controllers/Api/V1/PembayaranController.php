<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexPaymentRequest;
use App\Http\Requests\Procurement\UpsertPaymentRequest;
use App\Http\Resources\PembayaranResource;
use App\Models\Pembayaran;
use App\Services\Procurement\InvoicePaymentMonitoringService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PembayaranController extends Controller
{
    public function banks(): JsonResponse
    {
        return response()->json([
            'data' => collect(config('payment_banks'))->map(
                fn (array $bank, string $name): array => ['value' => $name, ...$bank]
            )->values()->all(),
        ]);
    }

    public function index(
        IndexPaymentRequest $request,
        InvoicePaymentMonitoringService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftarPembayaran($request->validated());

        return PembayaranResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }

    public function file(Pembayaran $pembayaran): BinaryFileResponse|JsonResponse
    {
        if ($pembayaran->pembayaran_file === null) {
            return response()->json(['message' => 'Bukti pembayaran belum tersedia.'], 404);
        }

        $filePath = Storage::disk('public')->path($pembayaran->pembayaran_file);

        if (! is_file($filePath)) {
            return response()->json(['message' => 'Bukti pembayaran tidak ditemukan.'], 404);
        }

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function store(
        UpsertPaymentRequest $request,
        InvoicePaymentMonitoringService $service
    ): JsonResponse {
        try {
            $payment = $service->createPayment($request->validated());

            return (new PembayaranResource($service->paymentData($payment)))
                ->response()
                ->setStatusCode(201);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function update(
        UpsertPaymentRequest $request,
        Pembayaran $pembayaran,
        InvoicePaymentMonitoringService $service
    ): JsonResponse {
        try {
            $updated = $service->updatePayment($pembayaran, $request->validated());

            return (new PembayaranResource($service->paymentData($updated)))->response();
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function destroy(
        Pembayaran $pembayaran,
        InvoicePaymentMonitoringService $service
    ): JsonResponse {
        $paymentCode = $pembayaran->pembayaran_id;
        $service->deletePayment($pembayaran);

        return response()->json([
            'message' => "Pembayaran {$paymentCode} berhasil dihapus.",
        ]);
    }
}
