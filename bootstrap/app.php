<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook',
            'stripe/connect-webhook',
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
            'superadmin' => \App\Http\Middleware\SuperAdminMiddleware::class,
            'check.subscription' => \App\Http\Middleware\CheckSubscription::class,
            'check.plan' => \App\Http\Middleware\CheckPlan::class,
            'facility.context' => \App\Http\Middleware\EnsureFacilityContext::class,
            'dashboard.guard' => \App\Http\Middleware\RedirectIfWrongDashboard::class,
        ]);

        // Family members can only reach the family portal
        $middleware->web(append: [
            \App\Http\Middleware\SetUserLanguage::class,
            \App\Http\Middleware\GuardFacilityContext::class,
            \App\Http\Middleware\KeepFamilyInPortal::class,
            // HIPAA protections (config/security.php)
            \App\Http\Middleware\EnforceIdleTimeout::class,
            \App\Http\Middleware\EnsureTwoFactor::class,
            \App\Http\Middleware\RequireBaa::class,
            \App\Http\Middleware\LogPatientAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Email the KassCare team about crashes (no patient information in the email).
        $exceptions->report(function (\Throwable $e) {
            \App\Support\ErrorAlert::report($e);
        });
    })
    ->create();
