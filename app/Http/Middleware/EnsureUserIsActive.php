<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Force-logout authenticated users whose account has been locked by an administrator.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $message = 'Tài khoản của bạn hiện đang bị khóa. Vui lòng liên hệ hỗ trợ.';

            if ($request->expectsJson()) {
                $request->session()->flash('error', $message);

                return response()->json([
                    'ok' => false,
                    'locked' => true,
                    'message' => $message,
                    'redirect' => route('login'),
                ], 403);
            }

            return redirect()
                ->route('login')
                ->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
