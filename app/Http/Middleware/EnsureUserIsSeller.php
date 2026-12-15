<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsSeller
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->seller) {
            if ($request->is('api/*')) {
                return response()->json(['message' => 'Not a seller'], 403);
            }

            return redirect()->route('seller.register');
        }

        return $next($request);
    }
}
