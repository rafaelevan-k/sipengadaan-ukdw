<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\KepalaBiro2DashboardResource;
use App\Services\Dashboard\KepalaBiro2DashboardService;

class KepalaBiro2DashboardController extends Controller
{
    public function __invoke(KepalaBiro2DashboardService $service): KepalaBiro2DashboardResource
    {
        return new KepalaBiro2DashboardResource($service->getDashboard());
    }
}
