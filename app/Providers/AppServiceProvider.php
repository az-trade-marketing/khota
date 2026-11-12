<?php

namespace App\Providers;

use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Support\Facades\Auth;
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
        setPermissionsTeamId(0); // UPDATE-02: platform level until a group is active (console, guests)
        // UPDATE-02 ADD1: «افتكرني» = 30 days on this device
        $guard = Auth::guard('web');
        if (method_exists($guard, 'setRememberDuration')) {
            $guard->setRememberDuration(60 * 24 * 30);
        }
        if (str_starts_with((string) config('app.url'), 'https://') && ! $this->app->environment('testing')) {
            URL::forceScheme('https');
        }

        // CLAUDE.md §3: owner (and admin) pass every gate.
        Gate::before(function ($user, $ability) {
            // UPDATE-02 W2: platform owner everywhere; the group manager (admin role in the ACTIVE group) inside it
            return GroupContext::isOwner($user) || $user->hasRole('admin') ? true : null;
        });

        View::composer('*', function ($view) {
            $view->with('settings', app(Settings::class)); // UPDATE-02: per active group (no static cache)
        });
    }
}
