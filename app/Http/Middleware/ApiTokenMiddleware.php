<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi belum dikirim.',
            ], 401);
        }

        $user = User::where('api_token', hash('sha256', $token))->first();

        if (! $user || $user->is_blocked) {
            return response()->json([
                'success' => false,
                'message' => 'Token autentikasi tidak valid.',
            ], 401);
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }
}
