<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\UnitPemohonDashboardRequest;
use App\Http\Resources\UnitPemohonDashboardResource;
use App\Services\Dashboard\UnitPemohonDashboardService;

class UnitPemohonDashboardController extends Controller
{
    public function __invoke(
        UnitPemohonDashboardRequest $request,
        UnitPemohonDashboardService $service,
    ): UnitPemohonDashboardResource {
        return new UnitPemohonDashboardResource(
            $service->getDashboard($request->validated())
        );
    }
}
