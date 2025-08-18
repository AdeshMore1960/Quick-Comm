<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

class Authenticate extends Middleware
{
    protected function redirectTo($request)
    {
        // For APIs do not redirect, just return null so Laravel produces 401 JSON
        if ($request->expectsJson() || $request->is('api/*')) {
            return null;
        }

        // Fallback for web routes (if any)
        return route('login'); // ensure your web login route exists if used

    }
}
