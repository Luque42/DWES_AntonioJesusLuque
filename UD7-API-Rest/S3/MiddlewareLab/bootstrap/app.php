<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\{EnsureUserNameIsAdmin, CheckMaintenanceMode, CheckEnvironment, LogRequest, AddResponseHeaders};

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(AddResponseHeaders::class);
        $middleware->append(CheckMaintenanceMode::class);
        $middleware->appendToGroup('api', LogRequest::class);
        $middleware->alias([
            'admin.name' => EnsureUserNameIsAdmin::class,
            'environment.check' => CheckEnvironment::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
