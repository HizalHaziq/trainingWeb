<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if ($request->is(
            'admin',
            'admin/*',
            'company',
            'company/*',
            'livewire/*',
            'livewire-*/*',
            'training-preview/*',
            'registration/confirmation/*',
            'registration/status',
            'registration/status/*',
            'registration/payment/*',
            'my-certificates',
            'my-certificates/*',
            'my-training',
            'my-training/*',
            'training-feedback/*',
        )) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if ($request->is('registration/status', 'registration/status/*', 'registration/confirmation/*', 'admin/registration-tracking/*', 'my-certificates/verify', 'my-training/confirm/*')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('X-Frame-Options', 'DENY');
        }

        if ($request->is('registration/status', 'registration/status/*', 'registration/confirmation/*', 'admin/registration-tracking/*')) {
            $response->headers->set('Content-Security-Policy', "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
        }

        if (app()->isProduction() && $request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
