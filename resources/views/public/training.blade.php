<x-public-layout :title="$training->title" :description="$training->short_description" :noindex="$preview">
    @if($preview)
        <aside aria-label="Staff Preview" class="border-b border-[var(--color-warning)] bg-[var(--color-warning-soft)] px-4 py-2.5 text-center text-sm font-medium text-[var(--color-warning)]">
            Staff preview · Status: {{ ucfirst($training->status->value) }}.
            <a class="underline underline-offset-4 ml-1 font-semibold" href="{{ \App\Filament\Resources\Trainings\TrainingResource::getUrl('edit', ['record' => $training]) }}">Return to editing</a>
        </aside>
    @endif

    {{-- Hero / Breadcrumb & Course Header --}}
    <section class="hero-surface border-b border-[var(--color-rule)] py-8 lg:py-8">
        <div class="page-container">
            <nav aria-label="Breadcrumb" class="mb-6 flex flex-wrap items-center gap-2 text-sm text-[var(--color-muted)]">
                <a href="{{ route('home') }}" class="hover:text-[var(--color-accent)] transition-colors">Home</a>
                <span aria-hidden="true" class="text-[var(--color-rule)]">/</span>
                <a href="{{ route('trainings.index') }}" class="hover:text-[var(--color-accent)] transition-colors">Training programmes</a>
                <span aria-hidden="true" class="text-[var(--color-rule)]">/</span>
                <span class="text-[var(--color-ink-2)] font-medium">{{ $training->category->name }}</span>
            </nav>

            <div class="grid items-center gap-8 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)] lg:gap-12">
                <div>
                    <span class="badge-accent">
                        {{ $training->category->name }}
                    </span>
                    
                    <h1 class="mt-3 text-3xl font-bold tracking-tight text-[var(--color-ink)] sm:text-4xl lg:text-5xl leading-tight">
                        {{ $training->title }}
                    </h1>
                    
                    <p class="mt-3 max-w-xl text-base leading-relaxed text-[var(--color-muted)]">
                        {{ $training->short_description }}
                    </p>
                    
                    <div class="mt-6 flex flex-wrap items-center gap-4 text-sm font-medium text-[var(--color-ink-2)]">
                        <span class="flex items-center gap-1.5">
                            <x-heroicon-o-clock class="size-4 text-[var(--color-accent)]"/>
                            {{ $training->durationLabel() }}
                        </span>
                        <span class="flex items-center gap-1.5">
                            <x-heroicon-o-user-group class="size-4 text-[var(--color-accent)]"/>
                            {{ ucfirst($training->delivery_type->value) }} delivery
                        </span>
                        <span class="flex items-center gap-1.5 font-bold text-[var(--color-accent)]">
                            <x-heroicon-o-banknotes class="size-4"/>
                            {{ $training->feeLabel() }}
                        </span>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <a href="#schedules" class="btn-primary text-sm text-[var(--color-accent-ink)]">
                            View dates & availability
                            <x-heroicon-o-arrow-down class="size-3.5"/>
                        </a>
                        @if(\App\Support\Brochures::exists($training->brochure_path))
                            <a class="btn-secondary text-sm" href="{{ $preview ? route('trainings.preview-brochure', $training) : route('trainings.brochure', $training->slug) }}">
                                <x-heroicon-o-arrow-down-tray class="size-3.5"/>
                                Download brochure (PDF)
                            </a>
                        @endif
                    </div>
                </div>

                <div class="training-detail-image relative overflow-hidden rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-3)]">
                    @php
                        $coverFallbackBase = ($training->id % 2 === 0) ? 'images/home/support-transport-seminar' : 'images/home/support-road-engineering';
                    @endphp
                    @if($training->cover_path || $training->thumbnail_path)
                        <img class="h-full w-full object-cover" src="{{ $training->coverUrl() }}" alt="{{ $training->title }}" width="800" height="550" fetchpriority="high" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
                    @else
                        <picture>
                            <source srcset="{{ asset($coverFallbackBase.'.avif') }}" type="image/avif">
                            <source srcset="{{ asset($coverFallbackBase.'.webp') }}" type="image/webp">
                            <img class="h-full w-full object-cover" src="{{ asset($coverFallbackBase.'.webp') }}" alt="{{ $training->title }}" width="800" height="550" fetchpriority="high" decoding="async" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
                        </picture>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- Main Course Details & Sticky Aside --}}
    <div class="page-container grid items-start gap-10 py-10 lg:grid-cols-[minmax(0,1fr)_minmax(280px,.5fr)] lg:gap-8 lg:py-10">
        <div class="min-w-0">
            {{-- Schedules & Session Booking --}}
            <section id="schedules" class="mb-10 scroll-mt-24 border-t border-[var(--color-rule)] pt-8" aria-labelledby="schedule-title">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                    <div>
                        <h2 id="schedule-title" class="text-xl font-bold tracking-tight text-[var(--color-ink)]">Choose a training date</h2>
                    </div>
                    <span class="text-sm text-[var(--color-muted)]">Times shown in Malaysia Time (MYT)</span>
                </div>
                
                <p class="mt-2 text-sm text-[var(--color-muted)]">
                    Choose an available session to register. Seat availability is checked again when you submit your registration.
                </p>
                @if(session('waitlist_status'))
                    <p role="status" class="mt-3 font-semibold">{{ session('waitlist_status') }}</p>
                @endif
                @if(session('waitlist_error'))
                    <p role="alert" class="mt-3 font-semibold text-[var(--color-error)]">{{ session('waitlist_error') }}</p>
                @endif

                <div class="mt-6 space-y-4">
                    @forelse($training->sessions as $session)
                        @php
                            $isCancelled = $session->status->value === 'cancelled';
                            $isPostponed = $session->status->value === 'postponed';
                            $isDraft = $session->status->value === 'draft';
                            $isRegistrationClosed = ! $isCancelled && ! $isPostponed && ! $isDraft && ($session->status->value === 'closed' || $session->registration_deadline->isPast() || $session->starts_at->isPast());
                            $availableSeats = $session->availableSeats();
                            $isFull = ! $isCancelled && ! $isPostponed && ! $isDraft && ! $isRegistrationClosed && $availableSeats === 0;
                        @endphp
                        <article class="rounded-xl border border-[var(--color-rule)] bg-[var(--color-surface)] p-5 transition-colors hover:border-[var(--color-accent)]/60">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-[var(--color-rule)] pb-4">
                                <div>
                                    <h3 class="text-base font-bold text-[var(--color-ink)] tabular-nums">
                                        {{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }}@if($session->ends_at->timezone(config('training.display_timezone'))->toDateString() !== $session->starts_at->timezone(config('training.display_timezone'))->toDateString()) – {{ $session->ends_at->timezone(config('training.display_timezone'))->format('d M Y') }}@endif
                                    </h3>
                                    <p class="mt-0.5 text-sm text-[var(--color-muted)] tabular-nums">
                                        {{ $session->starts_at->timezone(config('training.display_timezone'))->format('H:i') }} – {{ $session->ends_at->timezone(config('training.display_timezone'))->format('H:i') }} MYT
                                    </p>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    @if($isCancelled)
                                        <span class="badge-danger">Cancelled</span>
                                    @elseif($isPostponed)
                                        <span class="badge-warning">Postponed</span>
                                    @elseif($isDraft)
                                        <span class="badge-neutral">Draft</span>
                                    @elseif($isRegistrationClosed)
                                        <span class="badge-neutral">Closed</span>
                                    @elseif($isFull)
                                        <span class="badge-warning">Session full</span>
                                    @else
                                        <span class="badge-neutral">
                                            {{ ucfirst($session->status->value) }}
                                        </span>
                                        <span class="badge-accent tabular-nums">
                                            {{ $availableSeats }} seats available
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 grid gap-3 text-sm text-[var(--color-ink-2)] sm:grid-cols-2">
                                <div>
                                    <p class="font-semibold text-[var(--color-ink)] flex items-center gap-1.5">
                                        <x-heroicon-o-map-pin class="size-4 text-[var(--color-accent)]"/>
                                        Location
                                    </p>
                                    <p class="mt-1 text-[var(--color-muted)]">
                                        {{ $session->venue?->name ?? ($training->delivery_type->value === 'online' ? 'Online training' : 'Venue to be announced') }}
                                    </p>
                                    @if($session->venue)
                                        <p class="text-[var(--color-muted)]">{{ $session->venue->city }}@if($session->venue->state), {{ $session->venue->state }}@endif</p>
                                        @if($session->venue->address)<p class="text-[var(--color-muted)] text-sm mt-0.5">{{ $session->venue->address }}</p>@endif
                                    @endif
                                </div>
                                
                                <div>
                                    <p class="font-semibold text-[var(--color-ink)]">Registration deadline</p>
                                    <p class="mt-1 text-[var(--color-muted)]">
                                        {{ $session->registration_deadline->timezone(config('training.display_timezone'))->format('d M Y, H:i') }} MYT
                                    </p>
                                    @if($session->instructor)
                                        <p class="mt-2 font-semibold text-[var(--color-ink)]">Instructor</p>
                                        <p class="text-[var(--color-muted)]">{{ $session->instructor->name }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-4 border-t border-[var(--color-rule)] pt-4">
                                <div>
                                    <span class="text-sm text-[var(--color-muted)]">Fee per participant</span>
                                    <p class="text-lg font-bold text-[var(--color-ink)]">
                                        {{ $training->feeLabel($session->fee_cents) }}
                                    </p>
                                </div>

                                <div>
                                    @if($preview)
                                        <span class="text-sm font-semibold text-[var(--color-muted)]">Staff preview mode</span>
                                    @elseif($isCancelled)
                                        <span class="badge-danger">Session cancelled</span>
                                    @elseif($isPostponed)
                                        <span class="badge-warning">Session postponed</span>
                                    @elseif($isDraft)
                                        <span class="badge-neutral">Draft schedule</span>
                                    @elseif($isRegistrationClosed)
                                        <span class="badge-neutral">Registration closed</span>
                                    @elseif($isFull)
                                        <span class="badge-warning">Session is full</span>
                                        @if(\App\Models\TrainingWaitlistEntry::isAvailable())
                                            <form method="POST" action="{{ route('training-waitlist.join', $session) }}" class="mt-2">
                                                @csrf
                                                <button class="btn-secondary min-h-11" type="submit">Join the waitlist</button>
                                            </form>
                                        @endif
                                    @else
                                        <a class="btn-primary text-sm text-[var(--color-accent-ink)]" href="{{ route('trainings.register', ['slug' => $training->slug, 'session' => $session->id]) }}">
                                            Register for this session
                                            <x-heroicon-o-arrow-right class="size-3.5"/>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="rounded-xl border border-dashed border-[var(--color-rule)] bg-[var(--color-paper-2)] p-8 text-center">
                            <x-heroicon-o-calendar-days class="mx-auto size-8 text-[var(--color-accent)]"/>
                            <h3 class="mt-3 text-sm font-bold text-[var(--color-ink)]">New dates coming soon</h3>
                            <p class="mt-1 text-sm text-[var(--color-muted)]">There are no open sessions scheduled for this programme at this time.</p>
                        </div>
                    @endforelse
                </div>
            </section>

            {{-- Overview --}}
            <section aria-labelledby="overview-title">
                <h2 id="overview-title" class="text-xl font-bold tracking-tight text-[var(--color-ink)]">About this training</h2>
                <div class="rich-content mt-4">
                    {!! Str::sanitizeHtml($training->description ?? '') !!}
                </div>
            </section>

            {{-- Gallery & Brochures & Instructors --}}
            @include('public.training-media')

            {{-- Syllabus & Structured Sections --}}
            @foreach(['objectives' => 'Training objectives', 'learning_outcomes' => 'Learning outcomes', 'target_participants' => 'Who should attend', 'prerequisites' => 'Entry requirements'] as $field => $label)
                @if(filled($training->$field))
                    <section class="mt-8 border-t border-[var(--color-rule)] pt-6">
                        <h2 class="text-base font-bold text-[var(--color-ink)]">{{ $label }}</h2>
                        <p class="mt-3 text-base leading-relaxed whitespace-pre-line text-[var(--color-muted)]">
                            {{ $training->$field }}
                        </p>
                    </section>
                @endif
            @endforeach


        </div>

        {{-- Sticky Booking Summary Sidebar --}}
        <aside class="card-surface p-6 lg:sticky lg:top-24">
            <h3 class="text-sm font-bold text-[var(--color-ink)]">Course fee</h3>
            <p class="mt-2 text-3xl font-bold tracking-tight text-[var(--color-ink)] tabular-nums">
                {{ $training->feeLabel() }}
            </p>
            @if($training->promotional_fee_cents !== null)
                <p class="mt-1 text-sm text-[var(--color-muted)] line-through tabular-nums">
                    RM {{ number_format($training->fee_cents / 100, 2) }}
                </p>
            @endif
            <p class="mt-1 text-sm text-[var(--color-muted)]">Per participant, in Malaysian Ringgit (MYR)</p>

            <div class="mt-5 space-y-3 border-t border-[var(--color-rule)] pt-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-[var(--color-muted)]">Duration</span>
                    <strong class="font-semibold text-[var(--color-ink)]">{{ $training->durationLabel() }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-[var(--color-muted)]">Delivery</span>
                    <strong class="font-semibold text-[var(--color-ink)]">{{ ucfirst($training->delivery_type->value) }}</strong>
                </div>
                <div class="flex justify-between">
                    <span class="text-[var(--color-muted)]">Scheduled sessions</span>
                    <strong class="font-semibold text-[var(--color-ink)] tabular-nums">{{ $training->sessions->count() }}</strong>
                </div>
            </div>

            <a class="btn-primary mt-6 w-full text-sm text-[var(--color-accent-ink)]" href="#schedules">
                View available dates
                <x-heroicon-o-arrow-down class="size-3.5"/>
            </a>

            @if($training->registration_instructions)
                <div class="mt-5 border-t border-[var(--color-rule)] pt-4">
                    <p class="text-sm font-bold text-[var(--color-ink)]">Registration notes</p>
                    <p class="mt-1 text-sm leading-relaxed text-[var(--color-muted)] whitespace-pre-line">{{ $training->registration_instructions }}</p>
                </div>
            @endif

            <div class="mt-5 rounded-lg bg-[var(--color-accent-soft)] p-3 text-sm leading-relaxed text-[var(--color-accent)]">
                Select an open date from the schedule list to register individuals or corporate teams.
            </div>
        </aside>
    </div>
</x-public-layout>
