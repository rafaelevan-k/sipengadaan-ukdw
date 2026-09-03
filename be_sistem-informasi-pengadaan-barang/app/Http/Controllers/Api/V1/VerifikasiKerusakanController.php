<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexVerificationRequest;
use App\Http\Resources\VerifikasiKerusakanResource;
use App\Services\Procurement\DamageReportService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VerifikasiKerusakanController extends Controller
{
    public function index(
        IndexVerificationRequest $request,
        DamageReportService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftarVerifikasi($request->validated());

        return VerifikasiKerusakanResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
