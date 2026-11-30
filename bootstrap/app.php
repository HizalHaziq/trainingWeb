<?php

use App\Http\Middleware\AuthenticateCompanyCoordinator;
use App\Http\Middleware\EnsureCompanyCoordinatorAbility;
use App\Http\Middleware\RequireCurrentStaffAccess;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrustApprovedProxies;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->replace(TrustProxies::class, TrustApprovedProxies::class);
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        $middleware->append(SecurityHeaders::class);
        $middleware->web(append: [RequireCurrentStaffAccess::class]);
        $middleware->alias([
            'company.auth' => AuthenticateCompanyCoordinator::class,
            'company.ability' => EnsureCompanyCoordinatorAbility::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'payments/billplz/callback',
            'payments/stripe/webhook',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['access_code', 'case_reference']);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
