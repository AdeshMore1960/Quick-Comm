<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role)
    {
        $user = $request->user(); // uses guard from auth middleware

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        if ($role === 'admin' && $user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden: admin only'], 403);
        }

        return $next($request);
    }
}
