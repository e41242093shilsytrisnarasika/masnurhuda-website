<?php

namespace App\Http\Middleware;

use App\Models\Akun;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentikasi Bearer token dari login API (cache token_*).
 * Digunakan oleh aplikasi mobile — bukan Sanctum.
 */
class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (!$token) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Tidak terautentikasi.',
            ], 401);
        }

        $akunId = cache()->get('token_' . $token);

        if (!$akunId) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Token tidak valid atau sudah kedaluwarsa.',
            ], 401);
        }

        $akun = Akun::find($akunId);

        if (!$akun) {
            cache()->forget('token_' . $token);

            return response()->json([
                'status'  => 'error',
                'message' => 'Akun tidak ditemukan.',
            ], 401);
        }

        Auth::setUser($akun);
        $request->setUserResolver(fn () => $akun);

        return $next($request);
    }
}
