<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || !$user->is_active || !in_array($user->role, ['super_admin', 'content_manager', 'support', 'finance'], true)) {
            if ($user && !$user->is_active && $request->hasSession()) {
                \Illuminate\Support\Facades\Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized administrative access.',
                ], 403);
            }

            return redirect()->route('admin.login')->with('error', 'Administrator login required.');
        }

        return $next($request);
    }
}
