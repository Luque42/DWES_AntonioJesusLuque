<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserNameIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->input('user');
        if ($user !== 'admin') {
            return response()->json(['message' => 'Forbidden: admin only'], 403);
        }
        return $next($request);
    }
}
