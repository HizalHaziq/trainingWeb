@props(['title' => 'Welcome to MIROS Training Portal', 'description' => 'Explore training programmes, register for upcoming sessions and manage your training participation in one convenient platform.', 'noindex' => false, 'localAssetsOnly' => false])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <x-appearance-head :institutional="true" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="{{ $description }}">
    @if(config('training.demo_site') || $noindex)<meta name="robots" content="noindex, nofollow">@endif
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-site min-h-screen flex flex-col">
    <a href="#main-content" class="skip-link">Skip to content</a>
    <x-portal-header :company="$company" :local-assets-only="$localAssetsOnly" />
    <main id="main-content" tabindex="-1" class="flex-1 min-w-0">{{ $slot }}</main>
    <footer class="site-footer">
        <div class="page-container footer-grid">
            <div class="footer-brand-col">
                <a href="{{ route('home') }}" class="footer-brand-title">{{ config('app.name') }}</a>
                <p class="mt-3">Explore training programmes, find upcoming sessions and track individual bookings with your private access details.</p>
            </div>
            <nav aria-label="Participant support" class="footer-nav-col">
                <h2 class="footer-col-heading">Your training</h2>
                <a href="{{ route('trainings.index') }}">Training programmes</a>
                <a href="{{ route('home') }}#upcoming">Training schedule</a>
                <a href="{{ route('registration.status') }}">Track Registration</a>
                <a href="{{ route('individual.dashboard') }}">My Training</a>
                <a href="{{ route('certificates.my') }}">My certificates</a>
                @if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema())
                    <a href="{{ route('company.login') }}">Company Portal</a>
                    <a href="{{ route('company.register') }}">Register Company</a>
                @endif
            </nav>
            <nav aria-label="Portal support" class="footer-nav-col">
                <h2 class="footer-col-heading">Here to help</h2>
                <a href="{{ route('home') }}#registration-steps">How to register</a>
                <a href="{{ route('home') }}#help">Frequently asked questions</a>
                <a href="{{ route('home') }}#contact">Contact information</a>
                <a href="{{ route('filament.admin.auth.login') }}">Staff workspace</a>
            </nav>
        </div>
        <div class="page-container footer-bottom">
            <p>© {{ now()->year }} {{ config('app.name') }}</p>
            <nav aria-label="Website information"><a href="{{ route('information', 'privacy') }}">Privacy information</a><a href="{{ route('information', 'terms') }}">Terms of use</a></nav>
        </div>
    </footer>
    @livewireScriptConfig
</body>
</html>
