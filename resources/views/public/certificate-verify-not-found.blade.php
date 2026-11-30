<x-public-layout title="Certificate Verification — Not Found" description="The requested certificate could not be located.">
    <div class="mx-auto max-w-xl py-16 px-4 text-center">
        <div class="card-surface p-8 sm:p-10">
            <div class="mx-auto grid size-16 place-items-center rounded-2xl bg-[var(--color-error-soft)] text-[var(--color-error)] border border-[var(--color-error)]">
                <x-heroicon-o-exclamation-triangle class="size-8" />
            </div>

            <h1 class="mt-6 text-xl font-bold tracking-tight text-[var(--color-ink)]">Certificate not found</h1>
            <p class="mt-2 text-sm text-[var(--color-muted)] leading-relaxed">
                We could not find a certificate matching this link. Check the full verification link or scan the QR code on your certificate again. Contact the training team if you still need help.
            </p>

            <div class="mt-6 rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)]/60 p-3 text-sm text-[var(--color-muted)] break-all">
                Verification reference: {{ $token }}
            </div>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a href="{{ route('home') }}" class="btn-primary text-sm w-full sm:w-auto">
                    Return home
                </a>
                <a href="{{ route('certificates.my') }}" class="btn-secondary text-sm w-full sm:w-auto">
                    My Certificates
                </a>
            </div>
        </div>
    </div>
</x-public-layout>

