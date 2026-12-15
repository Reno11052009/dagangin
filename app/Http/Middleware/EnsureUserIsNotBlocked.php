<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsNotBlocked
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if($request->user()?->is_blocked, 403, 'Akun ini sedang diblokir.');

        return $next($request);
    }
}
