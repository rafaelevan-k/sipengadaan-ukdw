<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexDamageReportRequest;
use App\Http\Requests\Procurement\StoreDamageReportRequest;
use App\Http\Requests\Procurement\VerifyDamageReportRequest;
use App\Http\Resources\LaporanKerusakanResource;
use App\Http\Resources\PermohonanPengadaanResource;
use App\Models\LaporanKerusakan;
use App\Services\Dashboard\KrtDashboardService;
use App\Services\Procurement\DamageReportService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LaporanKerusakanController extends Controller
{
    public function index(
        IndexDamageReportRequest $request,
        DamageReportService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftar($request->validated());

        return LaporanKerusakanResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }

    public function store(
        StoreDamageReportRequest $request,
        DamageReportService $service
    ): JsonResponse {
        try {
            return (new LaporanKerusakanResource(
                $service->reportData($service->create($request->validated()))
            ))->response()->setStatusCode(201);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function show(
        LaporanKerusakan $laporanKerusakan,
        DamageReportService $service
    ): LaporanKerusakanResource {
        return new LaporanKerusakanResource($service->reportData($laporanKerusakan));
    }

    public function file(LaporanKerusakan $laporanKerusakan): BinaryFileResponse|JsonResponse
    {
        if ($laporanKerusakan->foto_file === null) {
            return response()->json(['message' => 'Laporan tidak memiliki foto bukti.'], 404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($laporanKerusakan->foto_file)) {
            return response()->json(['message' => 'Foto bukti tidak ditemukan.'], 404);
        }

        return response()->file($disk->path($laporanKerusakan->foto_file));
    }

    public function forwardToKrt(
        LaporanKerusakan $laporanKerusakan,
        DamageReportService $service
    ): LaporanKerusakanResource|JsonResponse {
        try {
            return new LaporanKerusakanResource(
                $service->reportData($service->forwardToKrt($laporanKerusakan))
            );
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function verify(
        VerifyDamageReportRequest $request,
        LaporanKerusakan $laporanKerusakan,
        DamageReportService $service
    ): LaporanKerusakanResource|JsonResponse {
        try {
            return new LaporanKerusakanResource(
                $service->reportData($service->verify($laporanKerusakan, $request->validated()))
            );
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function convertToProcurementRequest(
        LaporanKerusakan $laporanKerusakan,
        DamageReportService $service
    ): JsonResponse {
        try {
            return (new PermohonanPengadaanResource(
                $service->convertToProcurementRequest($laporanKerusakan)
            ))->response()->setStatusCode(201);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }
    }

    public function dashboard(KrtDashboardService $service): JsonResponse
    {
        return response()->json(['data' => $service->dashboard()]);
    }

    public function incomingForKrt(
        IndexDamageReportRequest $request,
        DamageReportService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftarMasukKrt($request->validated());

        return LaporanKerusakanResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }

    public function incomingDetailForKrt(
        LaporanKerusakan $laporanKerusakan,
        DamageReportService $service
    ): LaporanKerusakanResource {
        abort_unless($service->isVisibleInKrtQueue($laporanKerusakan), 404);

        return new LaporanKerusakanResource($service->reportData($laporanKerusakan));
    }
}
