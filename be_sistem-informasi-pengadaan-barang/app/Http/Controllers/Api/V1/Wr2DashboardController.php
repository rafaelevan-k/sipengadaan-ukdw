<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Procurement\IndexWr2DashboardRequest;
use App\Http\Resources\Wr2DashboardResource;
use App\Services\Dashboard\Wr2DashboardService;

class Wr2DashboardController extends Controller
{
    public function __invoke(
        IndexWr2DashboardRequest $request,
        Wr2DashboardService $service,
    ): Wr2DashboardResource {
        return new Wr2DashboardResource(
            $service->getDashboard($request->validated())
        );
    }
}
