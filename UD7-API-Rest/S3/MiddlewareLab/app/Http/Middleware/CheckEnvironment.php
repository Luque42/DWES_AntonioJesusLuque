<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckEnvironment
{
    public function handle(Request $request, Closure $next, string ...$allowed): Response
    {
        if (!in_array($request->query('environment'), $allowed, true)) {
            return response()->json(['error' => 'Entorno no permitido'], 403);
        }
        return $next($request);
    }
}
