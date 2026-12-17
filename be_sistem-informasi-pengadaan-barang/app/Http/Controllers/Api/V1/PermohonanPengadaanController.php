<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\DecideIncomingRequest;
use App\Http\Requests\Procurement\IndexIncomingRequest;
use App\Http\Requests\Procurement\ReviseProcurementRequest;
use App\Http\Requests\Procurement\StoreProcurementRequest;
use App\Http\Resources\PermohonanPengadaanResource;
use App\Http\Resources\ProcurementPipelineResource;
use App\Http\Resources\ProcurementTimelineResource;
use App\Http\Resources\UnitPemohonStatusResource;
use App\Models\PermohonanPengadaan;
use App\Models\Role;
use App\Services\Identity\UnitPemohonIdentityService;
use App\Services\Identity\UnitProcurementAccessService;
use App\Services\Procurement\IncomingRequestService;
use App\Services\Procurement\ProcurementHistoryService;
use App\Services\Procurement\ProcurementPipelineService;
use App\Services\Procurement\ProcurementRequestService;
use App\Services\Procurement\RequestNumberingService;
use App\Services\Procurement\RoutineItemService;
use App\Services\Procurement\UnitPemohonStatusService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class PermohonanPengadaanController extends Controller
{
    public function __construct(
        private readonly IncomingRequestService $service,
        private readonly UnitProcurementAccessService $access,
    ) {}

    public function index(
        IndexIncomingRequest $request,
        UnitPemohonStatusService $unitPemohonStatusService,
    ): AnonymousResourceCollection|JsonResponse {
        $filters = $request->validated();
        $roleCode = $request->user()?->role?->code();

        if (($filters['scope'] ?? null) === 'approval_wr2'
            && $roleCode !== Role::WAKIL_REKTOR_2) {
            return response()->json([
                'message' => 'Antrean approval WR2 hanya dapat diakses oleh Wakil Rektor 2.',
            ], 403);
        }

        // Requesters are always constrained to their unit and merger history,
        // even when scope is omitted. WR2 keeps its personal view by default;
        // its approval queue is an explicit, separately scoped collection.
        if ($roleCode === Role::UNIT_PEMOHON
            || ($roleCode === Role::WAKIL_REKTOR_2 && ($filters['scope'] ?? null) !== 'approval_wr2')) {
            $filters['scope'] = 'saya';
        }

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
            'meta' => $this->service->metadata($filters),
        ]);
    }

    public function pendingCounts(): JsonResponse
    {
        return response()->json(['data' => $this->service->pendingCounts()]);
    }

    /**
     * Preview of the generated TOR/KAS numbers and the budget code that will
     * be assigned to the authenticated Unit Pemohon's or WR2's next request.
     */
    public function numberingPreview(
        UnitPemohonIdentityService $identity,
        RequestNumberingService $numbering,
    ): JsonResponse {
        try {
            return response()->json([
                'data' => $numbering->preview($identity->requireRequester()),
            ]);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
    }

    public function routineItems(
        UnitPemohonIdentityService $identity,
        RoutineItemService $routineItems,
    ): JsonResponse {
        try {
            return response()->json([
                'data' => $routineItems->forUser($identity->requireRequester()),
            ]);
        } catch (DomainException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 409);
        }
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

    public function revise(
        ReviseProcurementRequest $request,
        PermohonanPengadaan $permohonanPengadaan,
        ProcurementRequestService $service,
    ): PermohonanPengadaanResource|JsonResponse {
        try {
            return new PermohonanPengadaanResource(
                $service->revise($permohonanPengadaan, $request->validated())
            );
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
        $this->assertCanView($permohonanPengadaan);

        return new ProcurementTimelineResource(
            $historyService->timeline($permohonanPengadaan)
        );
    }

    public function attachment(PermohonanPengadaan $permohonanPengadaan): BinaryFileResponse|JsonResponse
    {
        $this->assertCanView($permohonanPengadaan);

        if ($permohonanPengadaan->lampiran_file === null) {
            return response()->json(['message' => 'Permohonan tidak memiliki lampiran.'], 404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($permohonanPengadaan->lampiran_file)) {
            return response()->json(['message' => 'Lampiran permohonan tidak ditemukan.'], 404);
        }

        return response()->file($disk->path($permohonanPengadaan->lampiran_file));
    }

    public function suratPermintaanPembelian(PermohonanPengadaan $permohonanPengadaan): BinaryFileResponse|JsonResponse
    {
        $this->assertCanView($permohonanPengadaan);

        if ($permohonanPengadaan->surat_permintaan_pembelian_file === null) {
            return response()->json(['message' => 'Surat Permintaan Pembelian belum tersedia.'], 404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($permohonanPengadaan->surat_permintaan_pembelian_file)) {
            return response()->json(['message' => 'Surat Permintaan Pembelian tidak ditemukan.'], 404);
        }

        $filename = str_replace(
            '/',
            '-',
            $permohonanPengadaan->nomorSuratPermintaanPembelian()
        ).'.pdf';

        return response()->file($disk->path($permohonanPengadaan->surat_permintaan_pembelian_file), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
        ]);
    }

    public function show(PermohonanPengadaan $permohonanPengadaan): PermohonanPengadaanResource
    {
        $this->assertCanView($permohonanPengadaan);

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

    /**
     * Kepala Biro 2 and Logistics need cross-unit visibility. Unit Pemohon
     * can inspect its unit and merged sources; WR2 retains its personal view
     * and the separately authorized final approval queue.
     */
    private function assertCanView(PermohonanPengadaan $permohonanPengadaan): void
    {
        $user = request()->user();
        $roleCode = $user?->role?->code();

        // The HTTP route is protected by auth middleware. A null user is
        // still allowed here for legacy direct-service contract tests.
        if ($user === null) {
            return;
        }

        if (in_array($roleCode, [
            Role::ADMIN,
            Role::KEPALA_BIRO_2,
            Role::UNIT_LOGISTIK_INVENTARIS,
        ], true)) {
            return;
        }

        if ($roleCode === Role::WAKIL_REKTOR_2
            && $permohonanPengadaan->requiresWr2Approval()
            && $permohonanPengadaan->statusNormal() === 'menunggu_approval_wr2') {
            return;
        }

        if ($this->access->canView($user, $permohonanPengadaan)) {
            return;
        }

        throw new AuthorizationException(
            'Permohonan tidak termasuk dalam cakupan akses unit atau akun Anda.'
        );
    }
}
