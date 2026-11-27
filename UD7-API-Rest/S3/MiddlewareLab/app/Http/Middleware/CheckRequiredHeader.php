<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRequiredHeader
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->header('X-Lab-Client') !== 'classroom') {
            return response()->json(['error' => 'Cabecera X-Lab-Client requerida'], 400);
        }
        return $next($request);
    }
}
