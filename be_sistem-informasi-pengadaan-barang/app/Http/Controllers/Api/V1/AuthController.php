<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\AuthenticatedUserResource;
use App\Services\Audit\AuditLogService;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function csrfCookie(): JsonResponse
    {
        return response()->json([
            'csrf_token' => csrf_token(),
        ]);
    }

    public function register(
        RegisterRequest $request,
        AuthenticationService $service,
    ): JsonResponse {
        $user = $service->registerRequester($request->validated());

        return (new AuthenticatedUserResource($user))
            ->additional([
                'message' => 'Registrasi berhasil. Silakan login menggunakan NIK dan password Anda.',
            ])
            ->response()
            ->setStatusCode(201);
    }

    public function login(
        LoginRequest $request,
        AuthenticationService $service,
        AuditLogService $auditLog,
    ): AuthenticatedUserResource|JsonResponse {
        $user = $service->login(
            (string) $request->validated('username'),
            (string) $request->validated('password'),
        );

        if ($user === null) {
            return response()->json([
                'message' => 'NIK atau password tidak sesuai.',
            ], 401);
        }

        $auditLog->record([
            'user_id' => $user->user_id,
            'actor_name' => $user->user_name,
            'actor_role' => $user->role?->role_name,
            'module' => 'auth',
            'action' => 'login',
            'action_label' => 'masuk ke sistem',
            'reference' => $user->nik,
            'description' => $user->user_name.' berhasil login.',
        ]);

        return new AuthenticatedUserResource($user);
    }

    public function me(Request $request): AuthenticatedUserResource
    {
        return new AuthenticatedUserResource(
            $request->user()->load('role')
        );
    }

    public function logout(Request $request, AuditLogService $auditLog): JsonResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $auditLog->record([
                'user_id' => $user->user_id,
                'actor_name' => $user->user_name,
                'actor_role' => $user->role?->role_name,
                'module' => 'auth',
                'action' => 'logout',
                'action_label' => 'keluar dari sistem',
                'reference' => $user->nik,
                'description' => $user->user_name.' keluar dari sistem.',
            ]);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}
