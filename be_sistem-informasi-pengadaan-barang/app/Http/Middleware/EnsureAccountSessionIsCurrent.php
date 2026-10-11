<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountSessionIsCurrent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $next($request);
        }
        $user->refresh();
        $version = $request->session()->get('auth_version');
        // Existing sessions predating this migration can continue until a reset.
        if ($version === null && $user->auth_version === 0) {
            $request->session()->put('auth_version', 0);
            $version = 0;
        }
        $temporary = $user->password_reset_required;
        if ($version !== $user->auth_version || ($temporary && (
            $request->session()->get('password_reset_session') !== $user->password_reset_token ||
            $user->temporary_password_used_at === null ||
            $user->temporary_password_expires_at === null || $user->temporary_password_expires_at->isPast()
        ))) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return response()->json(['message' => 'Sesi telah dibatalkan atau kedaluwarsa. Silakan login kembali; hubungi Super Admin jika perlu reset ulang.'], 401);
        }
        if ($temporary && ! $request->routeIs('api.v1.auth.me', 'api.v1.auth.logout', 'api.v1.auth.password.update', 'api.v1.auth.csrf-cookie')) {
            return response()->json(['message' => 'Anda wajib mengganti kata sandi sementara sebelum mengakses aplikasi.', 'password_reset_required' => true], 403);
        }

        return $next($request);
    }
}
