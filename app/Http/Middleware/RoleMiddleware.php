<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, $role)
    {
        $user = $request->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        // Role check for both admin and seller
        if ($role === 'admin' && $user->role !== 'admin') {
            return response()->json(['message' => 'Forbidden: admin only'], 403);
        }

        if ($role === 'seller' && $user->role !== 'seller') {
            return response()->json(['message' => 'Forbidden: seller only'], 403);
        }

        return $next($request);
    }
}
