<?php

namespace App\Providers;

use App\Services\CartSyncService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('header', function ($view) {
            $view->with('webCart', app(CartSyncService::class)->items(auth()->user()));
        });
    }
}
