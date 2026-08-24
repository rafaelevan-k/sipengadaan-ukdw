<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Anggaran\UpsertAnggaranUnitRequest;
use App\Http\Resources\AnggaranUnitResource;
use App\Models\AnggaranUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AnggaranUnitController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        $budgets = AnggaranUnit::query()
            ->when(
                isset($validated['tahun']),
                fn ($query) => $query->where('tahun_anggaran', $validated['tahun'])
            )
            ->orderBy('nama_unit')
            ->get();

        return AnggaranUnitResource::collection($budgets);
    }

    public function store(UpsertAnggaranUnitRequest $request): JsonResponse
    {
        $budget = AnggaranUnit::query()->create($request->validated());

        return (new AnggaranUnitResource($budget))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        UpsertAnggaranUnitRequest $request,
        AnggaranUnit $anggaranUnit
    ): AnggaranUnitResource {
        $anggaranUnit->update($request->validated());

        return new AnggaranUnitResource($anggaranUnit->refresh());
    }
}
