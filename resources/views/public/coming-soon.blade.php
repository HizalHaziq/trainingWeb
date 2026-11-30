<x-public-layout title="Registration coming soon">
    <section class="page-container py-16 sm:py-24">
        <div class="mx-auto max-w-xl card-surface p-8 text-center sm:p-12">
            <span class="mx-auto grid size-14 place-items-center rounded-xl bg-[var(--color-accent-soft)] text-[var(--color-accent)]">
                <x-heroicon-o-calendar-days class="size-7"/>
            </span>
            <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-[var(--color-ink)]">
                Registration is not open yet
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-[var(--color-muted)]">
                You can explore programme information and schedules now. Registration is not available for this programme yet.
            </p>
            
            <div class="mt-6 rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-4 text-left">
                <h2 class="text-sm font-bold text-[var(--color-ink)]">{{ $training->title }}</h2>
                @if($session)
                    <p class="mt-1 text-sm text-[var(--color-muted)]">
                        {{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT — {{ $session->venue?->city ?? 'Online / venue to be announced' }}
                    </p>
                @endif
            </div>

            <p class="mt-5 text-sm text-[var(--color-muted)]">
                No application, seat reservation or payment has been created.
            </p>
            
            <div class="mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
                <a class="btn-primary text-sm" href="{{ route('trainings.show', $training->slug) }}#schedules">
                    <x-heroicon-o-arrow-left class="size-3.5"/> Back to programme
                </a>
                <a class="btn-secondary text-sm" href="{{ route('trainings.index') }}">
                    Explore other programmes
                </a>
            </div>
        </div>
    </section>
</x-public-layout>
