<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\CreateUnitRequest;
use App\Http\Requests\SuperAdmin\MergeUnitsRequest;
use App\Http\Requests\SuperAdmin\RenameUnitRequest;
use App\Http\Requests\SuperAdmin\ResetAccountPasswordRequest;
use App\Services\SuperAdmin\AccountPasswordService;
use App\Services\SuperAdmin\DirectoryService;
use App\Services\SuperAdmin\UnitManagementService;
use Illuminate\Http\JsonResponse;

class SuperAdminController extends Controller
{
    public function directory(DirectoryService $directory): JsonResponse
    {
        return $this->response($directory->directory());
    }

    public function resetPassword(ResetAccountPasswordRequest $request, int $userId, AccountPasswordService $passwords): JsonResponse
    {
        return $this->response($passwords->reset($request->user(), $userId, $request->validated('delivery')));
    }

    public function createUnit(CreateUnitRequest $request, UnitManagementService $units, DirectoryService $directory): JsonResponse
    {
        $units->create($request->validated());

        return $this->response($directory->directory(), 201);
    }

    public function renameUnit(RenameUnitRequest $request, int $unitId, UnitManagementService $units, DirectoryService $directory): JsonResponse
    {
        $units->rename($unitId, $request->validated('name'));

        return $this->response($directory->directory());
    }

    public function mergeUnits(MergeUnitsRequest $request, UnitManagementService $units, DirectoryService $directory): JsonResponse
    {
        $units->merge(array_map('intval', $request->validated('source_unit_ids')), (int) $request->validated('target_unit_id'));

        return $this->response($directory->directory());
    }

    private function response(array $data, int $status = 200): JsonResponse
    {
        return response()->json(['data' => $data], $status, ['Cache-Control' => 'private, no-store, max-age=0']);
    }
}
