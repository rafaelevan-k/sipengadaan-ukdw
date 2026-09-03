<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexInvoiceRequest;
use App\Http\Requests\Procurement\UpsertInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\Procurement\InvoicePaymentMonitoringService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InvoiceController extends Controller
{
    public function index(
        IndexInvoiceRequest $request,
        InvoicePaymentMonitoringService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftarInvoice($request->validated());

        return InvoiceResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }

    public function file(Invoice $invoice): BinaryFileResponse|JsonResponse
    {
        if ($invoice->invoice_file === null) {
            return response()->json(['message' => 'Lampiran invoice belum tersedia.'], 404);
        }

        $filePath = Storage::disk('public')->path($invoice->invoice_file);

        if (! is_file($filePath)) {
            return response()->json(['message' => 'Lampiran invoice tidak ditemukan.'], 404);
        }

        return response()->file($filePath, [
            'Content-Type' => 'application/pdf',
        ]);
    }

    public function store(
        UpsertInvoiceRequest $request,
        InvoicePaymentMonitoringService $service
    ): JsonResponse {
        try {
            $invoice = $service->createInvoice($request->validated());

            return (new InvoiceResource($service->invoiceData($invoice)))
                ->response()
                ->setStatusCode(201);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function update(
        UpsertInvoiceRequest $request,
        Invoice $invoice,
        InvoicePaymentMonitoringService $service
    ): JsonResponse {
        try {
            $updated = $service->updateInvoice($invoice, $request->validated());

            return (new InvoiceResource($service->invoiceData($updated)))->response();
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function destroy(
        Invoice $invoice,
        InvoicePaymentMonitoringService $service
    ): JsonResponse {
        try {
            $invoiceNumber = $invoice->invoice_nomor;
            $service->deleteInvoice($invoice);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        } catch (QueryException) {
            return response()->json([
                'message' => 'Invoice tidak dapat dihapus karena masih direferensikan oleh data lain.',
            ], 409);
        }

        return response()->json([
            'message' => "Invoice {$invoiceNumber} berhasil dihapus.",
        ]);
    }
}
