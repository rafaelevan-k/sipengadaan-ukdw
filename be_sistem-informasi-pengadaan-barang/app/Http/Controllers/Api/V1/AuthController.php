<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Auth\UpdateElectronicSignatureRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Models\User;
use App\Http\Resources\AuthenticatedUserResource;
use App\Services\Audit\AuditLogService;
use App\Services\Auth\AuthenticationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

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
                'message' => 'Registrasi berhasil. Silakan login menggunakan email dan password Anda.',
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
            (string) $request->validated('email'),
            (string) $request->validated('password'),
        );

        if ($user === null) {
            return response()->json([
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        $auditLog->record([
            'user_id' => $user->user_id,
            'actor_name' => $user->email,
            'actor_role' => $user->role?->role_name,
            'module' => 'auth',
            'action' => 'login',
            'action_label' => 'masuk ke sistem',
            'reference' => $user->email,
            'description' => $user->email.' berhasil login.',
        ]);

        return new AuthenticatedUserResource($user);
    }

    public function me(Request $request): AuthenticatedUserResource
    {
        return new AuthenticatedUserResource(
            $request->user()->load('role')
        );
    }

    public function updatePassword(
        UpdatePasswordRequest $request,
        AuditLogService $auditLog,
    ): JsonResponse {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $user->forceFill([
            'password' => Hash::make((string) $request->validated('password')),
        ])->save();

        // Keep the current verified session alive, but rotate its identifier
        // after this sensitive account change.
        $request->session()->regenerate();

        $auditLog->record([
            'module' => 'auth',
            'action' => 'update',
            'action_label' => 'mengubah kata sandi',
            'reference' => $user->email,
            'description' => 'Kata sandi akun diperbarui melalui pengaturan.',
        ]);

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    public function updateSignature(
        UpdateElectronicSignatureRequest $request,
        AuditLogService $auditLog,
    ): AuthenticatedUserResource|JsonResponse {
        $user = $request->user();
        $file = $request->file('signature');

        if (! $user instanceof User) {
            abort(401);
        }

        if (! $file instanceof UploadedFile) {
            return response()->json([
                'message' => 'Berkas tanda tangan tidak tersedia.',
            ], 422);
        }

        $disk = Storage::disk('local');
        $directory = 'electronic-signatures/'.$user->user_id;
        $storedPath = $disk->putFileAs($directory, $file, $file->hashName());

        if (! is_string($storedPath)) {
            return response()->json([
                'message' => 'Tanda tangan elektronik belum dapat disimpan.',
            ], 500);
        }

        $previousPath = $user->tanda_tangan_file;

        $user->forceFill([
            'tanda_tangan_file' => $storedPath,
            'tanda_tangan_diperbarui_pada' => now(),
        ])->save();

        if ($previousPath !== null && $previousPath !== $storedPath) {
            $disk->delete($previousPath);
        }

        $auditLog->record([
            'module' => 'auth',
            'action' => 'update',
            'action_label' => 'memperbarui tanda tangan elektronik',
            'reference' => $user->email,
            'description' => 'Tanda tangan elektronik akun diperbarui.',
        ]);

        return new AuthenticatedUserResource($user->load('role'));
    }

    public function signature(Request $request): BinaryFileResponse|JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $path = $user->tanda_tangan_file;

        if ($path === null) {
            return response()->json([
                'message' => 'Tanda tangan elektronik belum diatur.',
            ], 404);
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($path)) {
            return response()->json([
                'message' => 'Berkas tanda tangan elektronik tidak ditemukan.',
            ], 404);
        }

        return response()->file($disk->path($path), [
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Type' => $disk->mimeType($path) ?: 'image/png',
        ]);
    }

    public function destroySignature(Request $request, AuditLogService $auditLog): JsonResponse
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401);
        }

        $previousPath = $user->tanda_tangan_file;

        $user->forceFill([
            'tanda_tangan_file' => null,
            'tanda_tangan_diperbarui_pada' => null,
        ])->save();

        if ($previousPath !== null) {
            Storage::disk('local')->delete($previousPath);
        }

        $auditLog->record([
            'module' => 'auth',
            'action' => 'delete',
            'action_label' => 'menghapus tanda tangan elektronik',
            'reference' => $user->email,
            'description' => 'Tanda tangan elektronik akun dihapus.',
        ]);

        return response()->json([
            'message' => 'Tanda tangan elektronik berhasil dihapus.',
        ]);
    }

    public function logout(Request $request, AuditLogService $auditLog): JsonResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $auditLog->record([
                'user_id' => $user->user_id,
                'actor_name' => $user->email,
                'actor_role' => $user->role?->role_name,
                'module' => 'auth',
                'action' => 'logout',
                'action_label' => 'keluar dari sistem',
                'reference' => $user->email,
                'description' => $user->email.' keluar dari sistem.',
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
