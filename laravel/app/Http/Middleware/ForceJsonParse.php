<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Hostinger shared hosting tidak selalu meneruskan JSON body ke PHP.
 * Middleware ini memaksa parse JSON dari raw body jika request->all() kosong.
 */
class ForceJsonParse
{
    public function handle(Request $request, Closure $next)
    {
        // Jika Content-Type adalah JSON tapi request->all() kosong
        if ($request->isJson() && empty($request->all())) {
            $content = $request->getContent();
            if (!empty($content)) {
                $data = json_decode($content, true);
                if (is_array($data)) {
                    $request->merge($data);
                }
            }
        }

        return $next($request);
    }
}
