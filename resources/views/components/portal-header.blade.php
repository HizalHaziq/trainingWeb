@props(['company', 'localAssetsOnly' => false])
@php
    $configuredLogo = $company['company.logo'] ?? null;
    $logo = is_string($configuredLogo) && \App\Rules\SafePublicUrl::allows($configuredLogo) ? $configuredLogo : null;
    if ($localAssetsOnly && $logo && ! str_starts_with($logo, '/')) {
        $logo = null;
    }
@endphp
<header class="portal-header" x-data="{ open: false }" x-on:keydown.escape.window="if (open) { open = false; $refs.menuButton.focus(); }">
    <div class="page-container portal-header-inner">
        <a href="{{ route('home') }}" class="portal-brand" aria-label="MIROS Training Portal home">
            @if($logo)<img src="{{ $logo }}" width="44" height="44" alt="" class="portal-configured-logo">@endif
            <span class="portal-wordmark"><strong>MIROS</strong><span>Training Portal</span></span>
        </a>
        <button x-ref="menuButton" type="button" class="portal-menu-button" x-on:click="open = !open" x-bind:aria-expanded="open" aria-controls="portal-navigation" data-mobile-nav-toggle>
            <x-heroicon-o-bars-3 aria-hidden="true"/><span>Menu</span>
        </button>
        <nav id="portal-navigation" class="portal-navigation" x-bind:class="{ 'is-open': open }" aria-label="Main navigation">
            <a class="portal-nav-link" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a class="portal-nav-link" href="{{ route('trainings.index') }}" @if(request()->routeIs('trainings.*')) aria-current="page" @endif>Training Programmes</a>
            <a class="portal-nav-link" href="{{ route('home') }}#upcoming">Training Schedule</a>
            <a class="portal-nav-link" href="{{ route('registration.status') }}" @if(request()->routeIs('registration.status*')) aria-current="page" @endif>Track Registration</a>
            @if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema())
                <a class="portal-nav-link" href="{{ route('company.login') }}" @if(request()->routeIs('company.*') && ! request()->routeIs('company.register*')) aria-current="page" @endif>Company Portal</a>
                <a class="portal-nav-link" href="{{ route('company.register') }}" @if(request()->routeIs('company.register*')) aria-current="page" @endif>Register Company</a>
            @endif
            <a class="portal-nav-link" href="{{ route('home') }}#help">Help</a>
        </nav>
        <div class="portal-nav-tools">
            @auth
                @can('admin.access')<a href="{{ route('filament.admin.pages.dashboard') }}" class="portal-staff-link">Admin workspace<x-heroicon-o-arrow-up-right aria-hidden="true"/></a>@endcan
            @else
                <a href="{{ route('filament.admin.auth.login') }}" class="portal-staff-link">Staff login<x-heroicon-o-arrow-up-right aria-hidden="true"/></a>
            @endauth
            <x-appearance-controls />
        </div>
        @guest
            <nav class="portal-mobile-staff" x-bind:class="{ 'is-open': open }" aria-label="Staff access">
                <a class="portal-nav-link" href="{{ route('filament.admin.auth.login') }}">Staff login</a>
            </nav>
        @else
            @can('admin.access')
                <nav class="portal-mobile-staff" x-bind:class="{ 'is-open': open }" aria-label="Staff access">
                    <a class="portal-nav-link" href="{{ route('filament.admin.pages.dashboard') }}">Admin workspace</a>
                </nav>
            @endcan
        @endguest
    </div>
</header>
