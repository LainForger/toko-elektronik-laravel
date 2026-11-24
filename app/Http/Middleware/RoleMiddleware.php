<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Proteksi akses rute berdasarkan role user (admin / kasir).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!Auth::check()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            return redirect()->route('login');
        }

        $userRole = Auth::user()->role;

        if (!in_array($userRole, $roles, true)) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Akses ditolak! Anda tidak memiliki izin untuk melakukan aksi ini.',
                ], 403);
            }

            return redirect()->route('kasir.index')
                ->with('error', 'Akses ditolak! Fitur tersebut hanya dapat diakses oleh Admin.');
        }

        return $next($request);
    }
}
