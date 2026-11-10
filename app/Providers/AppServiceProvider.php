<?php

namespace App\Providers;

use App\Services\Settings;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Settings::class);
    }

    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://') && ! $this->app->environment('testing')) {
            URL::forceScheme('https');
        }

        // CLAUDE.md §3: owner (and admin) pass every gate.
        Gate::before(function ($user, $ability) {
            return $user->hasAnyRole(['owner', 'admin']) ? true : null;
        });

        View::composer('*', function ($view) {
            static $shared = null;
            $shared ??= ['settings' => app(Settings::class)];
            $view->with($shared);
        });
    }
}
