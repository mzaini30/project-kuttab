<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiUser
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->canUseApi(), 403);

        return $next($request);
    }
}
