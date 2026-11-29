<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileCompleted
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->hasCompleteBookingProfile()) {
            $message = 'Theo quy định đặt lịch (SC03), bạn cần cập nhật đầy đủ Số Căn cước công dân (CCCD), Số điện thoại và Ngày sinh trước khi thực hiện đặt lịch khám.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                    'redirect' => route('profile.edit'),
                ], 403);
            }

            return redirect()->route('profile.edit')->with('warning', $message);
        }

        return $next($request);
    }
}
