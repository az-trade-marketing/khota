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
use Illuminate\Routing\Middleware\SubstituteBindings;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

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
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
