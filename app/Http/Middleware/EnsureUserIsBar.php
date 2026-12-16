<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsBar
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isBar(), 403, 'Area riservata al personale del bar.');

        return $next($request);
    }
}
