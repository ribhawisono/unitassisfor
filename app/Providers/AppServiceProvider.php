<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        Paginator::defaultView('vendor.pagination.tailwind');
        Paginator::defaultSimpleView('vendor.pagination.simple-tailwind');

        \Illuminate\Support\Facades\View::composer(['components.footer', 'pages.kontak.index'], function ($view) {
            $view->with('kontakData', app(\App\Services\SiteSettings::class)->get('contact'));
        });

        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true);

        RateLimiter::for('admin-login', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
        RateLimiter::for('article-submissions', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
