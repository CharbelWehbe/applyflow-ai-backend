<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CheckPlanExpiry
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user) {
            $user->refreshPlanStatus();
        }

        return $next($request);
    }
}