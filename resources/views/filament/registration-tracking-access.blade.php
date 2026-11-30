<x-public-layout title="Manage Registration Tracking Access" :noindex="true" :local-assets-only="true">
    <section data-tracking-print-container class="page-container mx-auto max-w-3xl py-8 sm:py-12">
        <a href="{{ \App\Filament\Resources\Registrations\RegistrationResource::getUrl('view', ['record' => $registration], panel: 'admin') }}" class="text-link inline-flex min-h-11 items-center">Back to staff registration</a>
        <h1 class="portal-page-heading">Manage tracking access</h1>
        <p class="break-all font-semibold">{{ $registration->reference }}</p>

        @if(isset($accessCode))
            <x-private-registration-access :reference="$registration->reference" :code="$accessCode" />
        @elseif(!$available)
            <p role="status" class="mt-4">Tracking credential storage is awaiting database activation.</p>
        @else
            @if(session('status'))<p role="status" class="mt-4">{{ session('status') }}</p>@endif
            <form method="POST" action="{{ route('staff.registration-tracking.update', $registration) }}" class="card-surface mt-6 grid gap-4 p-5 sm:p-7">
                @csrf
                <input type="hidden" name="revision" value="{{ $credential?->revision }}">
                <p>Verify the participant’s identity through an approved MIROS channel before issuing or replacing a code. Replacing or revoking a code ends access for sessions using that code.</p>
                @if($credential)
                    <p>Current code status <strong>{{ $credential->revoked_at ? 'Revoked' : ($credential->expires_at->isPast() ? 'Expired' : 'Active') }}</strong></p>
                @endif
                <div>
                    <label for="case-reference" class="block font-semibold">MIROS recovery case reference</label>
                    <p id="case-reference-hint" class="mb-1 text-sm text-[var(--color-muted)]">Use the internal case identifier and leave out personal information.</p>
                    <input id="case-reference" name="case_reference" required maxlength="64" aria-describedby="case-reference-hint" class="min-h-12 w-full rounded-sm border border-[var(--color-rule-strong)] px-3">
                    @error('case_reference')<p role="alert" class="text-[var(--color-error)]">{{ $message }}</p>@enderror
                </div>
                <label class="flex items-center gap-2">
                    <input name="identity_verified" type="checkbox" value="1">
                    I verified the participant’s identity through an approved MIROS channel.
                </label>
                @error('identity_verified')<p role="alert" class="text-[var(--color-error)]">{{ $message }}</p>@enderror
                <div class="flex flex-wrap gap-3">
                    <button type="submit" name="operation" value="issue" class="btn-primary">{{ $credential ? 'Replace access code' : 'Issue access code' }}</button>
                    @if($credential && !$credential->revoked_at)
                        <button type="submit" name="operation" value="revoke" class="btn-secondary">Revoke access code</button>
                    @endif
                </div>
            </form>
        @endif
    </section>
</x-public-layout>
