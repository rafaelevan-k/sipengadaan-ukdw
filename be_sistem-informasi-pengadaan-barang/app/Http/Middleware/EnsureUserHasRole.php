<?php

namespace App\Http\Middleware;

use App\Models\Role;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$allowedRoles): Response
    {
        $user = $request->user();
        $role = $user?->role;

        if ($user === null || $role === null) {
            return response()->json([
                'message' => 'Autentikasi diperlukan untuk mengakses resource ini.',
            ], 401);
        }

        $roleCode = $role->code();

        if (in_array($roleCode, $allowedRoles, true) || ($roleCode === Role::ADMIN && ! in_array(Role::SUPER_ADMIN, $allowedRoles, true))) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Akun tidak memiliki hak akses untuk resource ini.',
            'role' => $roleCode,
            'allowed_roles' => array_values($allowedRoles),
        ], 403);
    }
}
