<?php

// app/Http/Middleware/AdminOrTeamHeadMiddleware.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminOrTeamHeadMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        
        if (!$user || (!$user->isAdmin() && !$user->isTeamHead())) {
            return response()->json([
                'message' => 'Unauthorized. Admin or Team Head access required.'
            ], 403);
        }

        return $next($request);
    }
}