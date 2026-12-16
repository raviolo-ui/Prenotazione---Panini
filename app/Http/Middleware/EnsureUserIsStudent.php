<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsStudent
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->isBar()) {
            return redirect()->route('bar.dashboard');
        }

        return $next($request);
    }
}
