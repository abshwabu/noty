<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['admin.ip' => \App\Http\Middleware\EnsureAdminIpAllowed::class, 'admin.2fa' => \App\Http\Middleware\EnsureAdminTwoFactor::class, 'admin.audit' => \App\Http\Middleware\RecordAdminAudit::class, 'sync.maintenance' => \App\Http\Middleware\RejectMaintenanceMode::class]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
