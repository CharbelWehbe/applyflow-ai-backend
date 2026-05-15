<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ProPlan
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()->plan !== 'pro') {
            return response()->json([
                'error'   => true,
                'message' => 'This feature requires a Pro plan.',
            ], 403);
        }

        return $next($request);
    }
}