<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckAge
{
    public function handle(Request $request, Closure $next): Response
    {
        $age = filter_var($request->input('age'), FILTER_VALIDATE_INT);
        if ($age === false || $age < 18) {
            return response()->json(['error' => 'Edad válida de al menos 18 años requerida'], 403);
        }
        return $next($request);
    }
}
