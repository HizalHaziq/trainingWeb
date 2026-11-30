@if($training->images->isNotEmpty())
    <section class="mt-8 border-t border-[var(--color-rule)] pt-6" aria-labelledby="gallery-title">
        <h2 id="gallery-title" class="text-base font-bold text-[var(--color-ink)]">Programme gallery</h2>
        <p class="mt-1 text-sm text-[var(--color-muted)]">Select an image below to view the programme gallery.</p>
        
        <div class="mt-4" x-data="{ selected: 0 }">
            @foreach($training->images as $image)
                <figure x-show="selected === {{ $loop->index }}" @if(!$loop->first) x-cloak @endif>
                    <img src="{{ \App\Support\PublicMedia::url($image->path) }}" alt="{{ $image->alt_text ?: $training->title.' programme image' }}" width="1200" height="800" loading="lazy" class="aspect-[16/10] w-full rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] object-cover" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
                    @if($image->alt_text)
                        <figcaption class="mt-2 text-sm text-[var(--color-muted)]">{{ $image->alt_text }}</figcaption>
                    @endif
                </figure>
            @endforeach
            
            <div class="mt-3 grid grid-cols-3 gap-2.5 sm:grid-cols-4" role="group" aria-label="Choose gallery image">
                @foreach($training->images as $image)
                    <button type="button" x-on:click="selected = {{ $loop->index }}" x-bind:aria-pressed="selected === {{ $loop->index }}" x-bind:class="selected === {{ $loop->index }} ? 'ring-2 ring-[var(--color-accent)] ring-offset-2' : 'opacity-80 hover:opacity-100'" class="overflow-hidden rounded-lg border border-[var(--color-rule)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-focus)] transition-opacity" aria-label="View image {{ $loop->iteration }}: {{ $image->alt_text ?: $training->title }}">
                        <img src="{{ \App\Support\PublicMedia::url($image->path) }}" alt="" width="240" height="160" loading="lazy" class="aspect-[3/2] w-full object-cover" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
                    </button>
                @endforeach
            </div>
        </div>
    </section>
@endif

@if(\App\Support\Brochures::exists($training->brochure_path))
    <div class="mt-6 rounded-xl border border-[var(--color-rule)] bg-[var(--color-paper-2)] p-5">
        <h3 class="text-sm font-bold text-[var(--color-ink)]">Training syllabus & brochure</h3>
        <p class="mt-1 text-sm text-[var(--color-muted)]">Download the programme brochure in PDF format.</p>
        <div class="mt-3">
            <a class="btn-secondary text-sm inline-flex" href="{{ $preview ? route('trainings.preview-brochure', $training) : route('trainings.brochure', $training->slug) }}">
                <x-heroicon-o-arrow-down-tray class="size-3.5"/>
                Download brochure (PDF)
            </a>
        </div>
    </div>
@endif

@php($instructors = $training->sessions->pluck('instructor')->filter()->unique('id'))
@if($instructors->isNotEmpty())
    <section class="mt-8 border-t border-[var(--color-rule)] pt-6" aria-labelledby="instructors-title">
        <h2 id="instructors-title" class="text-base font-bold text-[var(--color-ink)]">Meet your instructors</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach($instructors as $instructor)
                <article class="card-surface p-5">
                    @if($instructor->photo_path)
                        <img class="mb-3 size-14 rounded-full border border-[var(--color-rule)] object-cover" src="{{ \App\Support\PublicMedia::url($instructor->photo_path) }}" alt="{{ $instructor->name }}" width="112" height="112" loading="lazy" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
                    @endif
                    <h3 class="text-sm font-bold text-[var(--color-ink)]">{{ $instructor->name }}</h3>
                    @if($instructor->professional_title)
                        <p class="mt-0.5 text-sm font-semibold text-[var(--color-accent)]">{{ $instructor->professional_title }}</p>
                    @endif
                    @if($instructor->specialization)
                        <p class="mt-2 text-sm text-[var(--color-muted)]">{{ $instructor->specialization }}</p>
                    @endif
                    @if($instructor->biography)
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-[var(--color-ink-2)]">{{ $instructor->biography }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </section>
@endif
