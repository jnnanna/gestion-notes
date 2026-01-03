<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;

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
        // Fix for older MySQL versions where default utf8mb4 index length is too long
        // Ensures string columns default to 191 chars so unique indexes don't exceed limit
        Schema::defaultStringLength(191);
    }
}
