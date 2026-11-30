<x-public-layout title="My Training" :noindex="true" :local-assets-only="true">
    <section class="page-container mx-auto max-w-2xl! py-10 sm:py-14" aria-labelledby="individual-sign-in">
        <header class="portal-page-heading mb-6">
            <h1 id="individual-sign-in">My Training</h1>
            <p>Access your bookings, payments and certificates with your email address.</p>
        </header>
        @if(session('status'))
            <p role="status" class="mb-5 rounded border border-[var(--color-rule)] p-4">{{ session('status') }}</p>
        @endif
        @isset($token)
            <form method="POST" action="{{ route('individual.authenticate', $token) }}">
                @csrf
                <button class="btn-primary min-h-12" type="submit">Confirm sign-in</button>
            </form>
        @else
            <form method="POST" action="{{ route('individual.request-link') }}" class="grid gap-4">
                @csrf
                <div>
                    <label for="individual-email" class="form-label">Email address</label>
                    <input id="individual-email" name="email" type="email" autocomplete="email" value="{{ old('email') }}" required class="form-input min-h-12"
                        @error('email') aria-invalid="true" aria-describedby="individual-email-error" @enderror>
                    @error('email')<p id="individual-email-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <button class="btn-primary min-h-12 justify-self-start" type="submit">Email me a sign-in link</button>
            </form>
        @endisset
    </section>
</x-public-layout>
