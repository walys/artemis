<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\EnsureMasterIsAuthenticated;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\ResolveCurrentCompany;
use App\Http\Middleware\EnsureCompanyNotBlocked;
use App\Http\Middleware\EnsureSubscriptionAccessible;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->appendToGroup('api', [
            SetLocale::class,
        ]);
        
        $middleware->alias([
            'master.auth' => \App\Http\Middleware\EnsureMasterIsAuthenticated::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'company.current' => \App\Http\Middleware\ResolveCurrentCompany::class,
            'company.not_blocked' => \App\Http\Middleware\EnsureCompanyNotBlocked::class,
            'subscription.accessible' => \App\Http\Middleware\EnsureSubscriptionAccessible::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();