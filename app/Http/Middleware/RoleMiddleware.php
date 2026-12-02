<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->is_active) {
            Auth::logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản của bạn đã bị khóa bởi Quản trị viên.',
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => 'Tài khoản của bạn đã bị khóa bởi Quản trị viên.',
            ]);
        }

        $userRole = strtolower(trim((string) $user->role?->role_name));

        $allowedRoles = array_map(fn ($r) => strtolower(trim($r)), $roles);

        if (! in_array($userRole, $allowedRoles, true)) {
            abort(403, 'Bạn không có quyền truy cập khu vực này (Quy định phân quyền SC02).');
        }

        return $next($request);
    }
}
