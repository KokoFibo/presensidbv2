<?php

use App\Http\Middleware\AuthenticatePresensiService;
use App\Http\Middleware\AuthenticatePresensiMigration;
use App\Http\Middleware\EnsureApiAbility;
use App\Http\Middleware\EnsureApiManager;
use App\Http\Middleware\EnsureDeveloper;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventIndexing;
use App\Http\Middleware\ResolveDeveloperEmployeeContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(HandleCors::class);
        $middleware->append(PreventIndexing::class);
        $middleware->web(append: [
            HandleInertiaRequests::class,
        ]);
        $middleware->alias([
            'api.ability' => EnsureApiAbility::class,
            'api.manager' => EnsureApiManager::class,
            'developer' => EnsureDeveloper::class,
            'developer.context' => ResolveDeveloperEmployeeContext::class,
            'presensi.service' => AuthenticatePresensiService::class,
            'presensi.migration' => AuthenticatePresensiMigration::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
