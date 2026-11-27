<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LogRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        \Illuminate\Support\Facades\Log::info('MiddlewareLab request', [
            'method' => $request->method(),
            'path' => $request->path(),
        ]);
        return $next($request);
    }
}
