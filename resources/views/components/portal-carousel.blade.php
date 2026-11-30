@props(['banners'])
<section class="portal-banner-band" aria-label="Training announcements">
    <div class="page-container">
        @if($banners->isNotEmpty())
            <div class="portal-carousel" x-data="bannerCarousel({{ $banners->count() }})" role="region" aria-roledescription="carousel" aria-label="Training updates"
                x-on:mouseenter="interact('hovered', true)" x-on:mouseleave="interact('hovered', false)"
                x-on:focusin="interact('focused', true)" x-on:focusout="$nextTick(() => interact('focused', $el.contains(document.activeElement)))"
                x-on:keydown.left.prevent="previous()" x-on:keydown.right.prevent="next()">
                <h2 class="visually-hidden">Training announcements</h2>
                <div class="portal-slides" x-bind:aria-live="playing ? 'off' : 'polite'">
                    @foreach($banners as $banner)
                        <article class="portal-slide" x-show="index === {{ $loop->index }}" @if(!$loop->first)x-cloak @endif role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $banners->count() }}">
                            <div class="portal-slide-copy">
                                <h2>{{ $banner->title }}</h2>
                                @if($banner->description)<p>{{ $banner->description }}</p>@endif
                                @if($banner->actionUrl() && $banner->cta_label)<a class="btn-primary" href="{{ $banner->actionUrl() }}">{{ $banner->cta_label }}<x-heroicon-o-arrow-right class="size-4" aria-hidden="true"/></a>@endif
                            </div>
                            <img class="portal-slide-image" src="{{ $banner->imageUrl() }}" width="1000" height="600" alt="{{ $banner->alt_text }}" @if($loop->first)fetchpriority="high"@else decoding="async"@endif
                                x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
                        </article>
                    @endforeach
                </div>
                @if($banners->count() > 1)
                    <div class="portal-carousel-controls">
                        <button type="button" class="portal-carousel-arrow" x-on:click="previous()" aria-label="Previous training update"><x-heroicon-o-chevron-left aria-hidden="true"/></button>
                        <div class="portal-carousel-dots" role="group" aria-label="Choose a training update">
                            @foreach($banners as $banner)<button type="button" x-on:click="goTo({{ $loop->index }})" x-bind:aria-pressed="index === {{ $loop->index }}" aria-label="Go to slide {{ $loop->iteration }}: {{ $banner->title }}"><span></span></button>@endforeach
                        </div>
                        <button type="button" class="portal-carousel-play" x-on:click="togglePlayback()" x-bind:disabled="reducedMotion" x-bind:aria-label="playing ? 'Pause training updates' : 'Play training updates'" x-bind:title="reducedMotion ? 'Automatic rotation is disabled by your reduced-motion preference' : (playing ? 'Pause training updates' : 'Play training updates')"><span x-text="playing ? 'Pause' : 'Play'">Play</span></button>
                        <button type="button" class="portal-carousel-arrow" x-on:click="next()" aria-label="Next training update"><x-heroicon-o-chevron-right aria-hidden="true"/></button>
                    </div>
                @endif
            </div>
        @else
            <div class="portal-banner-fallback">
                <h1>Find training that fits your team.</h1>
                <p>Explore training programmes, compare upcoming dates and register yourself or your company.</p>
                <a class="btn-primary" href="{{ route('trainings.index') }}">Browse training courses<x-heroicon-o-arrow-right class="size-4" aria-hidden="true"/></a>
            </div>
        @endif
    </div>
</section>
