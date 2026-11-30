@props(['training'])
@php
    $session = $training->sessions->first(fn (\App\Models\TrainingSession $candidate): bool => $candidate->isAcceptingRegistrations()) ?? $training->sessions->first();
    $placeholderBase = ($training->id % 2 === 0) ? 'images/home/support-transport-seminar' : 'images/home/support-road-engineering';
@endphp
<article {{ $attributes->class(['training-card']) }}>
    <div class="training-card-media">
        @if($training->thumbnail_path)
            <img src="{{ $training->thumbnailUrl() }}" width="640" height="360" alt="{{ $training->title }}" loading="lazy" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
        @else
            <picture>
                <source srcset="{{ asset($placeholderBase.'.avif') }}" type="image/avif">
                <source srcset="{{ asset($placeholderBase.'.webp') }}" type="image/webp">
                <img src="{{ asset($placeholderBase.'.webp') }}" width="640" height="360" alt="{{ $training->title }}" loading="lazy" decoding="async" x-data="{ failed: false }" x-on:error="if (!failed) { failed = true; $el.src = @js(asset('images/training-fallback.svg')); }">
            </picture>
        @endif
    </div>
    <div class="training-card-content">
        <div class="course-category">
            <span class="course-category-badge">{{ $training->category->name }}</span>
            <span class="course-delivery-badge">{{ ucfirst($training->delivery_type->value) }}</span>
        </div>
        <h3><a href="{{ route('trainings.show', $training->slug) }}">{{ $training->title }}</a></h3>
        <p class="course-description">{{ $training->short_description }}</p>
        <dl class="course-facts">
            <div>
                <dt>Next session</dt>
                <dd>@if($session){{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }}@else Dates to be announced @endif</dd>
            </div>
            <div>
                <dt>Location</dt>
                <dd>{{ $session?->venue?->city ?? ($training->delivery_type->value === 'online' ? 'Online' : 'To be announced') }}</dd>
            </div>
            <div>
                <dt>Duration</dt>
                <dd>{{ $training->durationLabel() }}</dd>
            </div>
            <div>
                <dt>Availability</dt>
                <dd class="course-availability">@if($session){{ $session->isAcceptingRegistrations() ? $session->availableSeats().' seats available' : 'Registration closed' }}@else Coming soon @endif</dd>
            </div>
        </dl>
        <div class="course-card-action">
            <div>
                <p class="course-fee-label">Fee per participant</p>
                <p class="course-fee">{{ $training->feeLabel($session?->fee_cents) }}</p>
            </div>
            <a href="{{ route('trainings.show', $training->slug) }}" class="btn-secondary" aria-label="View details for {{ $training->title }}">View details</a>
        </div>
    </div>
</article>
