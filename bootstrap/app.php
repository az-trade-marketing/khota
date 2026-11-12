<?php

use App\Http\Middleware\EnsureConsent;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureTwoFactor;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\KidMode;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetActiveGroup;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(ForceHttps::class);
        $middleware->append(NoIndex::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [
            SetActiveGroup::class, // UPDATE-02 W2 (priority: before route-model binding)
            EnsurePasswordChanged::class,
            EnsureTwoFactor::class,
        ]);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetActiveGroup::class);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'consent' => EnsureConsent::class,
            'kid' => KidMode::class,
        ]);
        $middleware->encryptCookies(except: ['khota_theme']);
        // UPDATE-02 ADD1: an expired session lands on the login page with a message (not silently)
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->hasCookie(config('session.cookie')) && ! $request->is('login')) {
                session()->flash('status_warn', 'الجلسة خلصت — ادخل تاني وهترجع مكانك.');
            }

            return route('login');
        });
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // UPDATE-02 ADD1: never the raw «419 PAGE EXPIRED» page — back to the same form, input kept (never secrets), Arabic hint
        // (Laravel maps TokenMismatchException → HttpException 419 before render callbacks run)
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            $msg = 'الصفحة فضلت مفتوحة كتير، دوس تاني';
            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                return response()->json(['message' => $msg, 'csrf' => csrf_token()], 419);
            }
            $prev = (string) $request->headers->get('referer');
            $same = $prev !== '' && parse_url($prev, PHP_URL_HOST) === $request->getHost();
            $to = $same ? $prev : (auth()->check() ? url('/') : route('login'));

            return redirect()->to($to)
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password', 'pin']))
                ->with('status_warn', $msg);
        });
    })->create();
