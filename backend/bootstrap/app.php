<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Persist Shopee environment selection across requests
        // - In 'web' group: session-backed persistence
        // - In 'api' group: allow explicit `?env=` on requests
        $middleware->appendToGroup('web', \App\Http\Middleware\SetShopeeEnvironment::class);
        $middleware->appendToGroup('api', \App\Http\Middleware\SetShopeeEnvironment::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
