<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Audit\IndexAuditLogRequest;
use App\Http\Resources\AuditLogResource;
use App\Services\Audit\AuditLogService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AuditLogController extends Controller
{
    public function index(
        IndexAuditLogRequest $request,
        AuditLogService $service
    ): AnonymousResourceCollection {
        $payload = $service->daftar($request->validated());

        return AuditLogResource::collection($payload['items'])->additional([
            'meta' => $payload['meta'],
        ]);
    }
}
