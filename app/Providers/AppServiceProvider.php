<?php

namespace App\Providers;

use App\Services\Settings;
use App\Support\GroupContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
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
        // UPDATE-03 W3: public Mushaf guard rails — guests per IP, signed-in users per account
        RateLimiter::for('public-mushaf', fn ($r) => $r->user() ? Limit::perMinute(300)->by('u'.$r->user()->id) : Limit::perMinute(90)->by('ip'.$r->ip()));
        // UPDATE-06 W5: audio files are served WITHOUT a session (no cookies per ayah) — members' links never expire, guests' do
        RateLimiter::for('audio', function ($r) {
            $kid = $r->hasSession() ? $r->session()->get('kid_child_id') : null;
            if ($r->hasSession() && ($r->user() || $kid)) {
                return Limit::perMinute(1200)->by('u'.($r->user()?->id ?? 'k'.$kid));
            }

            return ($r->route('ayah') !== null || $r->route('hash') !== null) && ! $r->query('expires') && ! (int) $r->query('e', 0) ? Limit::perMinute(1200)->by('m'.$r->ip()) : Limit::perMinute(400)->by('ip'.$r->ip());
        });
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
