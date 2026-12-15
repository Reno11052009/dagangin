<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureUserIsSeller;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsNotBlocked;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withBroadcasting(
        __DIR__.'/../routes/channels.php',
        // Aplikasi mobile memakai Bearer token (guard "api"), bukan cookie sesi.
        // Middleware ini mengeset user resolver agar otorisasi channel privat
        // dari Flutter memakai user token, bukan sesi web.
        ['middleware' => ['auth.api_token']],
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'seller' => EnsureUserIsSeller::class,
            'admin' => EnsureUserIsAdmin::class,
            'active' => EnsureUserIsNotBlocked::class,
            'auth.api_token' => \App\Http\Middleware\ApiTokenMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
