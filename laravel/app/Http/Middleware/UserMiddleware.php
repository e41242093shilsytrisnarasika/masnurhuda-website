<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class UserMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Logika pengecekan login (WAJIB ADA agar website aman)
        if (!Session::has('user')) {
            return redirect()->route('login');
        }

        // 2. Tangkap respon dari rute yang dituju jika user sudah login
        $response = $next($request);

        // 3. Tambahkan Header pencegah Cache agar tidak bisa di-back setelah logout
        return $response->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate')
                        ->header('Pragma', 'no-cache')
                        ->header('Expires', 'Sat, 01 Jan 1990 00:00:00 GMT');
    }
}