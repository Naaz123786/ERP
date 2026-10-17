<?php

namespace App\Providers;

use App\View\Composers\SidebarComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Old MySQL / shared-hosting safe index length (the legacy DB uses utf8mb4 + short varchars).
        Schema::defaultStringLength(191);
        Paginator::useBootstrapFive();

        View::composer('partials.sidebar', SidebarComposer::class);
    }
}
