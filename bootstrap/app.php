<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\RequireSuperAdmin;
use App\Http\Middleware\RequireTenantRole;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckAccountStatus;
use App\Http\Middleware\EnsureDailyAttendance;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'tenant' => IdentifyTenant::class,
            'tenant.active' => EnsureTenantIsActive::class,
            'role.super_admin' => RequireSuperAdmin::class,
            'role.tenant' => RequireTenantRole::class,
            'permission' => CheckPermission::class,
            'account.active' => CheckAccountStatus::class,
            'attendance.required' => EnsureDailyAttendance::class,
        ]);

        $middleware->api(prepend: [
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();

