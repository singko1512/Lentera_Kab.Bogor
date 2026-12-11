<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->append(\App\Http\Middleware\SecurityHeadersMiddleware::class);

        $middleware->web(append: [
            \App\Http\Middleware\ResolveActiveAuthGuard::class,
        ]);

        $middleware->prependToPriorityList(
            \Illuminate\Auth\Middleware\Authenticate::class,
            \App\Http\Middleware\ResolveActiveAuthGuard::class,
        );

        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'role.kesbangpol' => \App\Http\Middleware\EnsureKesbangpolRole::class,
            'role.dinas' => \App\Http\Middleware\EnsureDinasRole::class,
            'role.admin' => \App\Http\Middleware\EnsureAdminRole::class,
            'role.user' => \App\Http\Middleware\EnsureUserRole::class,
            'role.bidang' => \App\Http\Middleware\EnsureBidangRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
