<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (config('lab.maintenance')) {
            return response()->json(['error' => 'El sitio está en mantenimiento'], 503);
        }
        return $next($request);
    }
}
