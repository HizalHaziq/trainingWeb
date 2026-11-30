@props([
    'title' => 'Company Portal',
    'coordinator',
    'company',
])
@php
    $canManageEmployees = $coordinator->role->canManageEmployees();
    $canRegisterTraining = $coordinator->role->canRegisterTraining();
    $canManageCoordinators = $coordinator->role->canManageCoordinators();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · Company Portal · {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('images/favicon.svg') }}" type="image/svg+xml">
    @livewireStyles
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f5f6f7] text-[#1f2328] antialiased min-h-screen" x-data="{ sidebarOpen: false }" x-on:keydown.escape.window="sidebarOpen = false">
    <a href="#company-main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-[#ffa500] focus:px-4 focus:py-2 focus:text-sm focus:font-bold focus:text-[#101010]">Skip to content</a>

    <div class="min-h-screen flex">
        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen" x-transition.opacity x-cloak class="fixed inset-0 z-40 bg-black/60 lg:hidden" x-on:click="sidebarOpen = false" aria-hidden="true"></div>

        <!-- Charcoal MIROS Sidebar -->
        <aside
            class="fixed inset-y-0 left-0 z-50 w-72 shrink-0 bg-[#141618] text-slate-100 flex flex-col border-r border-white/10 transition-transform duration-200 lg:static lg:translate-x-0"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            aria-label="Company Portal navigation"
        >
            <div class="px-5 py-5 border-b border-white/10 flex items-center justify-between gap-3">
                <a href="{{ route('company.dashboard') }}" class="flex flex-col leading-tight">
                    <span class="text-xl font-extrabold tracking-wider text-[#fdb61a]">MIROS</span>
                    <span class="text-xs font-medium text-slate-300 mt-0.5">Company Training Portal</span>
                </a>
                <button type="button" class="lg:hidden rounded-lg p-2 text-slate-300 hover:bg-white/10 hover:text-white" x-on:click="sidebarOpen = false" aria-label="Close navigation menu">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="px-5 py-3.5 border-b border-white/10 bg-white/[0.03]">
                <p class="text-sm font-semibold text-white truncate" title="{{ $company->name }}">{{ $company->name }}</p>
                <p class="text-xs text-slate-400 mt-0.5 truncate">{{ $company->registration_number ?: 'Verified Organization' }}</p>
            </div>

            <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-6 text-sm">
                <!-- Overview -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Overview</p>
                    <a href="{{ route('company.dashboard') }}" @class([
                        'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                        'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.dashboard'),
                        'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.dashboard'),
                    ])>
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                        <span>Dashboard</span>
                    </a>
                </div>

                <!-- Employee Management -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Employee Management</p>
                    <div class="space-y-1">
                        <a href="{{ route('company.employees.index') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.employees.index', 'company.employees.show', 'company.employees.edit'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.employees.index', 'company.employees.show', 'company.employees.edit'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>All Employees</span>
                        </a>
                        @if($canManageEmployees)
                            <a href="{{ route('company.employees.create') }}" @class([
                                'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                                'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.employees.create'),
                                'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.employees.create'),
                            ])>
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                                <span>Add Employee</span>
                            </a>
                        @endif
                        <a href="{{ route('company.employees.former') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.employees.former'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.employees.former'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>
                            <span>Former Employees</span>
                        </a>
                    </div>
                </div>

                <!-- Training Management -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Training Management</p>
                    <div class="space-y-1">
                        <a href="{{ route('company.trainings.index') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.trainings.index'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.trainings.index'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                            <span>Available Training</span>
                        </a>
                        @if($canRegisterTraining)
                            <a href="{{ route('company.trainings.register') }}" @class([
                                'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                                'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.trainings.register', 'company.trainings.register-session'),
                                'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.trainings.register', 'company.trainings.register-session'),
                            ])>
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                <span>Register Employees</span>
                            </a>
                        @endif
                        @if($coordinator->canApproveBookings() && \App\Models\Registration::supportsCompanyApproval())
                            <a href="{{ route('company.registrations.approvals') }}" @class([
                                'flex min-h-11 items-center gap-3 rounded-lg px-3 py-2.5 font-medium',
                                'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.registrations.approvals'),
                                'text-slate-200 hover:bg-white/10 hover:text-white' => !request()->routeIs('company.registrations.approvals'),
                            ])>Booking approvals</a>
                        @endif
                        <a href="{{ route('company.registrations.upcoming') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.registrations.upcoming'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.registrations.upcoming'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span>Upcoming Training</span>
                        </a>
                        <a href="{{ route('company.registrations.history') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.registrations.history'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.registrations.history'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Training History</span>
                        </a>
                    </div>
                </div>

                <!-- Certificates -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Certificates</p>
                    <div class="space-y-1">
                        <a href="{{ route('company.certificates.index') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.certificates.index'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.certificates.index'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <span>Employee Certificates</span>
                        </a>
                        <a href="{{ route('company.certificates.downloads') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.certificates.downloads'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.certificates.downloads'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                            <span>Download Certificates</span>
                        </a>
                    </div>
                </div>

                <!-- Company Account -->
                <div>
                    <p class="px-3 mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Company Account</p>
                    <div class="space-y-1">
                        <a href="{{ route('company.profile') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.profile'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.profile'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <span>Company Profile</span>
                        </a>
                        @if($canManageCoordinators)
                            <a href="{{ route('company.coordinators') }}" @class([
                                'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                                'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.coordinators'),
                                'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.coordinators'),
                            ])>
                                <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                                <span>Authorized Coordinators</span>
                            </a>
                        @endif
                        <a href="{{ route('company.settings') }}" @class([
                            'flex items-center gap-3 px-3 py-2.5 rounded-lg font-medium transition-colors',
                            'bg-[#fdb61a] !text-[#101010] font-bold' => request()->routeIs('company.settings'),
                            'text-slate-200 hover:bg-white/10 hover:text-white' => ! request()->routeIs('company.settings'),
                        ])>
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Account Settings</span>
                        </a>
                    </div>
                </div>
            </nav>

            <div class="p-4 border-t border-white/10 text-xs text-slate-400">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-slate-300 hover:text-[#fdb61a]">
                    <span>Return to Public Portal</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 min-w-0 flex flex-col">
            <header class="sticky top-0 z-30 bg-white border-b border-slate-200 px-4 sm:px-6 lg:px-8 min-h-16 py-2 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <button type="button" class="lg:hidden inline-flex items-center justify-center rounded-lg border border-slate-200 p-2 text-slate-700 hover:bg-slate-100 min-h-[44px] min-w-[44px]" x-on:click="sidebarOpen = true" aria-label="Open navigation menu">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h1 class="!text-base sm:!text-lg !leading-snug !max-w-none font-bold text-[#1f2328] truncate">{{ $title }}</h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <div class="hidden sm:flex flex-col items-end leading-tight">
                        <span class="text-sm font-semibold text-[#1f2328]">{{ $coordinator->user->name }}</span>
                        <span class="text-xs text-slate-500">{{ $coordinator->role->label() }}</span>
                    </div>
                    <form method="POST" action="{{ route('company.logout') }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 hover:border-slate-400 min-h-[40px]">
                            <span>Sign out</span>
                        </button>
                    </form>
                </div>
            </header>

            <main id="company-main" tabindex="-1" class="flex-1 p-4 sm:p-6 lg:p-8 max-w-7xl w-full mx-auto space-y-6">
                @if(session('status'))
                    <div role="status" class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
                        {{ session('status') }}
                    </div>
                @endif

                @if(session('error'))
                    <div role="alert" class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">
                        {{ session('error') }}
                    </div>
                @endif

                @if($errors->any())
                    <div role="alert" class="rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-900">
                        <p class="font-semibold">Please review the following details:</p>
                        <ul class="mt-1 list-disc list-inside space-y-0.5">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScriptConfig
</body>
</html>
