<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\DecideIncomingRequest;
use App\Http\Requests\Procurement\IndexIncomingRequest;
use App\Http\Requests\Procurement\StoreProcurementRequest;
use App\Http\Resources\PermohonanPengadaanResource;
use App\Http\Resources\ProcurementPipelineResource;
use App\Http\Resources\ProcurementTimelineResource;
use App\Http\Resources\UnitPemohonStatusResource;
use App\Models\PermohonanPengadaan;
use App\Services\Procurement\IncomingRequestService;
use App\Services\Procurement\ProcurementHistoryService;
use App\Services\Procurement\ProcurementPipelineService;
use App\Services\Procurement\ProcurementRequestService;
use App\Services\Procurement\UnitPemohonStatusService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PermohonanPengadaanController extends Controller
{
    public function __construct(
        private readonly IncomingRequestService $service
    ) {}

    public function index(
        IndexIncomingRequest $request,
        UnitPemohonStatusService $unitPemohonStatusService,
    ): AnonymousResourceCollection|JsonResponse {
        $filters = $request->validated();

        if (($filters['scope'] ?? null) === 'saya') {
            try {
                $payload = $unitPemohonStatusService->daftar($filters);

                return UnitPemohonStatusResource::collection($payload['items'])->additional([
                    'meta' => $payload['meta'],
                ]);
            } catch (DomainException $exception) {
                return response()->json([
                    'message' => $exception->getMessage(),
                ], 409);
            }
        }

        return PermohonanPengadaanResource::collection(
            $this->service->daftar($filters)
        )->additional([
            'meta' => $this->service->metadata(),
        ]);
    }

    public function store(
        StoreProcurementRequest $request,
        ProcurementRequestService $service,
    ): JsonResponse {
        try {
            return (new PermohonanPengadaanResource(
                $service->create($request->validated())
            ))->response()->setStatusCode(201);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }

    public function pipeline(ProcurementPipelineService $pipelineService): ProcurementPipelineResource
    {
        return new ProcurementPipelineResource($pipelineService->getPipeline());
    }

    public function timeline(
        PermohonanPengadaan $permohonanPengadaan,
        ProcurementHistoryService $historyService
    ): ProcurementTimelineResource {
        return new ProcurementTimelineResource(
            $historyService->timeline($permohonanPengadaan)
        );
    }

    public function attachment(PermohonanPengadaan $permohonanPengadaan): BinaryFileResponse|JsonResponse
    {
        if ($permohonanPengadaan->lampiran_file === null) {
            return response()->json(['message' => 'Permohonan tidak memiliki lampiran.'], 404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($permohonanPengadaan->lampiran_file)) {
            return response()->json(['message' => 'Lampiran permohonan tidak ditemukan.'], 404);
        }

        return response()->file($disk->path($permohonanPengadaan->lampiran_file));
    }

    public function show(PermohonanPengadaan $permohonanPengadaan): PermohonanPengadaanResource
    {
        return new PermohonanPengadaanResource(
            $permohonanPengadaan->load([
                'user',
                'detailBarangPengadaan',
                'approvalPengadaan.user',
            ])
        );
    }

    public function approval(
        DecideIncomingRequest $request,
        PermohonanPengadaan $permohonanPengadaan
    ): PermohonanPengadaanResource|JsonResponse {
        try {
            return new PermohonanPengadaanResource(
                $this->service->putuskan($permohonanPengadaan, $request->validated())
            );
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }
}
