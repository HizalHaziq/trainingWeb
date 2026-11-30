<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title') · {{ config('app.name') }}</title>
    @if(is_file(public_path('js/appearance.js')))<x-appearance-head :institutional="true" />@endif
    <style>
        {!! file_get_contents(resource_path('css/tokens.css')) !!}
        {!! file_get_contents(resource_path('css/appearance.css')) !!}
        {!! file_get_contents(resource_path('css/institutional-tokens.css')) !!}
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; background: var(--color-paper); color: var(--color-ink); font: 400 var(--text-md)/1.55 var(--font-body); }
        .error-container { width: 100%; max-width: 1280px; margin-inline: auto; padding-inline: clamp(16px, 3vw, 32px); }
        .error-header { border-top: 4px solid var(--miros-gold); background: var(--color-surface); border-bottom: 1px solid var(--color-rule); }
        .error-header-inner { display: flex; align-items: center; justify-content: space-between; gap: var(--space-md); min-height: 4rem; padding-block: 0.75rem; }
        .error-brand { display: inline-flex; align-items: center; gap: 0.65rem; color: var(--color-ink); font-size: 1.0625rem; font-weight: 600; text-decoration: none; }
        .error-brand img { width: 32px; height: 32px; }
        .error-main { max-width: 44rem; padding-block: 4rem; }
        .error-panel { background: var(--color-surface); border: 1px solid var(--color-rule); border-radius: var(--radius-card); padding: 2rem; }
        .error-code { display: inline-flex; align-items: center; padding: 0.2rem 0.6rem; border-radius: var(--radius-sm); background: var(--color-paper-2); border: 1px solid var(--color-rule); color: var(--color-muted); font-size: var(--text-xs); font-weight: 600; margin-bottom: 0.75rem; }
        h1 { font-size: var(--text-display); font-weight: 600; letter-spacing: -0.02em; line-height: 1.2; margin: 0 0 0.75rem; overflow-wrap: break-word; }
        p { margin: 0 0 1.5rem; color: var(--color-muted); max-width: 60ch; }
        .error-actions { display: flex; flex-wrap: wrap; gap: 0.625rem; }
        .error-actions a { display: inline-flex; align-items: center; justify-content: center; min-height: 2.75rem; padding: 0.5rem 1rem; border-radius: var(--radius-sm); border: 1px solid var(--color-rule-strong); color: var(--color-ink); background: var(--color-surface); font-size: var(--text-sm); font-weight: 600; text-decoration: none; }
        .error-actions a:first-child { background: var(--color-accent-fill); color: var(--miros-black); border-color: var(--color-accent-fill); }
        .error-actions a:hover { opacity: 0.94; }
    </style>
</head>
<body class="public-error">
    <header class="error-header">
        <div class="error-container error-header-inner">
            <a class="error-brand" href="{{ route('home') }}">
                <img src="{{ asset('images/favicon.svg') }}" alt="" width="32" height="32">
                <span>{{ config('app.name') }}</span>
            </a>
            <x-appearance-controls />
        </div>
    </header>
    <main class="error-container error-main">
        <div class="error-panel">
            <p class="error-code">Error @yield('code')</p>
            <h1>@yield('title')</h1>
            <p>@yield('message')</p>
            <nav class="error-actions" aria-label="Next steps">
                <a href="{{ route('home') }}">Go to homepage</a>
                <a href="{{ route('registration.status') }}">Check registration</a>
            </nav>
        </div>
    </main>
</body>
</html>
