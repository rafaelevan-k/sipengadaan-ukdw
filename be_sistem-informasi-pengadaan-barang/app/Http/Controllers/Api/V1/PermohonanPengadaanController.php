<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\DecideIncomingRequest;
use App\Http\Requests\Procurement\IndexIncomingRequest;
use App\Http\Resources\PermohonanPengadaanResource;
use App\Http\Resources\ProcurementPipelineResource;
use App\Models\PermohonanPengadaan;
use App\Services\Procurement\IncomingRequestService;
use App\Services\Procurement\ProcurementPipelineService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PermohonanPengadaanController extends Controller
{
    public function __construct(
        private readonly IncomingRequestService $service
    ) {}

    public function index(IndexIncomingRequest $request): AnonymousResourceCollection
    {
        return PermohonanPengadaanResource::collection(
            $this->service->daftar($request->validated())
        )->additional([
            'meta' => $this->service->metadata(),
        ]);
    }

    public function pipeline(ProcurementPipelineService $pipelineService): ProcurementPipelineResource
    {
        return new ProcurementPipelineResource($pipelineService->getPipeline());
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
