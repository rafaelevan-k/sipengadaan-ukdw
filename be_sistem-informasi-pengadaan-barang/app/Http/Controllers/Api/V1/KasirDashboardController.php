<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexKasirDashboardRequest;
use App\Http\Resources\KasirDashboardResource;
use App\Services\Procurement\InvoicePaymentMonitoringService;

class KasirDashboardController extends Controller
{
    public function __invoke(
        IndexKasirDashboardRequest $request,
        InvoicePaymentMonitoringService $service
    ): KasirDashboardResource {
        return new KasirDashboardResource($service->dashboard($request->validated()));
    }
}
