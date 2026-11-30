<x-public-layout>
    <section class="miros-hero" aria-labelledby="hero-title">
        <picture class="miros-hero-media" aria-hidden="true">
            <source media="(max-width: 47.999rem)" srcset="{{ asset('images/home/hero-workshop-mobile.avif') }}" type="image/avif">
            <source media="(max-width: 47.999rem)" srcset="{{ asset('images/home/hero-workshop-mobile.webp') }}" type="image/webp">
            <source srcset="{{ asset('images/home/hero-workshop-desktop.avif') }}" type="image/avif">
            <source srcset="{{ asset('images/home/hero-workshop-laptop.webp') }} 1024w, {{ asset('images/home/hero-workshop-desktop.webp') }} 1376w" sizes="100vw" type="image/webp">
            <img class="miros-hero-photo" src="{{ asset('images/home/hero-workshop-desktop.webp') }}" width="1376" height="768" alt="" fetchpriority="high" decoding="async">
        </picture>
        <div class="miros-hero-overlay" aria-hidden="true"></div>
        <div class="page-container miros-hero-grid">
            <div class="miros-hero-copy">
                <p class="miros-hero-eyebrow"><span class="miros-hero-eyebrow-dot" aria-hidden="true"></span>Malaysian Road Safety &amp; Professional Training</p>
                <h1 id="hero-title">Develop your skills through <span>professional training.</span></h1>
                <p>Explore training programmes, register for upcoming sessions and manage your training participation in one convenient platform.</p>
                <div class="miros-hero-actions">
                    <a class="btn-primary" href="{{ route('trainings.index') }}">Explore Training Programmes<x-heroicon-o-arrow-right aria-hidden="true"/></a>
                    <a class="miros-hero-secondary" href="#upcoming">View Training Schedule<x-heroicon-o-arrow-down aria-hidden="true"/></a>
                </div>
            </div>
            <div class="miros-start-panel">
                <p class="miros-panel-kicker">Quick participant access</p>
                <h2>A clear path from learning to participation.</h2>
                <p>Choose a programme that fits your goals. We’ll guide you through the next steps.</p>
                <nav aria-label="Get started" class="miros-task-links">
                    <a href="{{ route('trainings.index') }}"><span><x-heroicon-o-academic-cap aria-hidden="true"/><span>Find a programme<small>Compare topics, fees and requirements</small></span></span><x-heroicon-o-arrow-up-right aria-hidden="true"/></a>
                    <a href="{{ route('registration.status') }}"><span><x-heroicon-o-clipboard-document-check aria-hidden="true"/><span>Track your registration<small>Check your status and next steps</small></span></span><x-heroicon-o-arrow-up-right aria-hidden="true"/></a>
                    <a href="{{ route('certificates.my') }}"><span><x-heroicon-o-document-check aria-hidden="true"/><span>Find your certificates<small>Access certificates already issued to you</small></span></span><x-heroicon-o-arrow-up-right aria-hidden="true"/></a>
                    @if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema())
                        <a href="{{ route('company.register') }}"><span><x-heroicon-o-building-office-2 aria-hidden="true"/><span>Register your company<small>Create a Company Portal account and password</small></span></span><x-heroicon-o-arrow-up-right aria-hidden="true"/></a>
                    @else
                        <a href="#contact"><span><x-heroicon-o-building-office-2 aria-hidden="true"/><span>Corporate training enquiries<small>Contact the MIROS Secretariat for group bookings</small></span></span><x-heroicon-o-arrow-up-right aria-hidden="true"/></a>
                    @endif
                </nav>
            </div>
        </div>
    </section>
    <section class="portal-course-search" aria-labelledby="finder-title">
        <div class="page-container">
            <form method="get" action="{{ route('trainings.index') }}" class="portal-search-form" role="search">
                <div class="portal-search-Intro">
                    <p class="portal-search-kicker">Programme finder</p>
                    <h2 id="finder-title">What would you like to learn?</h2>
                </div>
                <div><label for="home-search" class="form-label">Programme or topic</label><input id="home-search" name="q" type="search" maxlength="120" class="form-input" placeholder="Search training programmes"></div>
                <div><label for="home-category" class="form-label">Training category</label><select id="home-category" name="category" class="form-input"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->slug }}">{{ $category->name }}</option>@endforeach</select></div>
                <button class="btn-primary" type="submit"><x-heroicon-o-magnifying-glass aria-hidden="true"/>Search programmes</button>
            </form>
        </div>
    </section>
    <section class="section-space home-programmes-band" aria-labelledby="programmes-title">
        <div class="page-container">
            <div class="section-heading"><div><p class="home-section-kicker">Featured training</p><h2 id="programmes-title" class="section-title">Find your next learning opportunity</h2><p class="section-subtitle">Explore programme details, session dates and registration requirements.</p></div><a class="text-link" href="{{ route('trainings.index') }}">View all programmes<x-heroicon-o-arrow-right aria-hidden="true"/></a></div>
            <div class="course-grid">
                @forelse($featured as $training)<x-training-card :training="$training" />
                @empty<div class="miros-empty"><x-heroicon-o-calendar-days aria-hidden="true"/><div><h3>New programmes will be listed here</h3><p>There are no published programmes to display right now. Check the training catalogue for updates.</p><a class="text-link" href="{{ route('trainings.index') }}">Open training catalogue</a></div></div>@endforelse
            </div>
            @if($categories->isNotEmpty())
                <nav id="categories" class="category-discovery" aria-label="Browse training by category"><span class="category-discovery-label">Explore by category</span>@foreach($categories as $category)<a href="{{ route('trainings.index', ['category' => $category->slug]) }}"><span>{{ $category->name }}</span><span class="category-count">{{ $category->trainings_count }}</span></a>@endforeach</nav>
            @endif
        </div>
    </section>
    <section id="upcoming" class="upcoming-band section-space" aria-labelledby="sessions-heading">
        <div class="page-container">
            <div class="section-heading"><div><p class="home-section-kicker">Training calendar</p><h2 id="sessions-heading" class="section-title">Plan around your schedule</h2><p class="section-subtitle">Upcoming sessions in Malaysia Time (MYT). Seats are checked again when you register.</p></div><a class="text-link" href="{{ route('trainings.index', ['sort' => 'upcoming']) }}">Browse training dates<x-heroicon-o-arrow-right aria-hidden="true"/></a></div>
            <div class="session-list">
                @forelse($sessions as $session)
                    <article class="session-row">
                        <div class="session-date"><time datetime="{{ $session->starts_at->toIso8601String() }}">{{ $session->starts_at->timezone(config('training.display_timezone'))->format('d M Y') }}</time><span>{{ $session->starts_at->timezone(config('training.display_timezone'))->format('H:i') }} MYT</span></div>
                        <div class="session-programme"><h3><a href="{{ route('trainings.show', $session->training->slug) }}">{{ $session->training->title }}</a></h3><p class="session-meta"><span>{{ $session->venue?->city ?? ($session->training->delivery_type->value === 'online' ? 'Online' : 'Venue to be announced') }}</span><span aria-hidden="true">·</span><span>{{ $session->training->durationLabel() }}</span></p></div>
                        <div class="session-pricing"><p class="session-fee">{{ $session->training->feeLabel($session->fee_cents) }}</p><p class="session-seats">{{ $session->isAcceptingRegistrations() ? $session->availableSeats().' seats available' : 'Registration closed' }}</p></div>
                        <a class="btn-secondary" href="{{ route('trainings.show', $session->training->slug) }}#schedules" aria-label="View dates for {{ $session->training->title }}">View dates<x-heroicon-o-arrow-right aria-hidden="true"/></a>
                    </article>
                @empty<div class="miros-empty"><x-heroicon-o-calendar-days aria-hidden="true"/><div><h3>No upcoming sessions yet</h3><p>Session dates will appear here once they are published.</p></div></div>@endforelse
            </div>
        </div>
    </section>
    @if($banners->isNotEmpty())<x-portal-carousel :banners="$banners" />@endif
    <section id="registration-steps" class="section-space home-pathway-band" aria-labelledby="registration-steps-title">
        <div class="page-container">
            <div class="home-pathway-header">
                <div class="home-pathway-copy">
                    <p class="home-section-kicker">How registration works</p>
                    <h2 id="registration-steps-title" class="section-title">From a programme to your place</h2>
                    <p class="section-subtitle">Register for yourself or coordinate a booking for your organization with clear session capacity and registration tracking.</p>
                    <a class="text-link mt-4" href="{{ route('trainings.index') }}">Start with a programme<x-heroicon-o-arrow-right aria-hidden="true"/></a>
                </div>
                <figure class="home-pathway-figure">
                    <picture>
                        <source srcset="{{ asset('images/home/support-transport-seminar.avif') }}" type="image/avif">
                        <source srcset="{{ asset('images/home/support-transport-seminar.webp') }}" type="image/webp">
                        <img src="{{ asset('images/home/support-transport-seminar.webp') }}" width="960" height="536" alt="Adult professionals participating in a transport safety and professional learning seminar" decoding="async">
                    </picture>
                    <figcaption>Structured classroom and technical learning sessions for individuals and sponsored organizations.</figcaption>
                </figure>
            </div>
            <ol class="registration-steps">
                <li><span class="step-index" aria-hidden="true">1</span><h3>Find the right programme</h3><p>Read the objectives, requirements and fee, then choose an available session.</p></li>
                <li><span class="step-index" aria-hidden="true">2</span><h3>Add your details</h3><p>Enter participant and sponsorship information. Review everything before submitting.</p></li>
                <li><span class="step-index" aria-hidden="true">3</span><h3>Keep track of your place</h3><p>Save your reference and follow the next steps shown on your registration confirmation.</p></li>
            </ol>
        </div>
    </section>
    <section id="help" class="section-space miros-help-band" aria-labelledby="help-title">
        <div class="page-container miros-help-grid">
            <div class="miros-help-aside">
                <p class="home-section-kicker">Participant support</p>
                <h2 id="help-title" class="section-title">A little guidance,<br>every step of the way.</h2>
                <p class="section-subtitle">The essentials to help you plan and manage your training.</p>
                <figure class="miros-help-photo">
                    <picture>
                        <source srcset="{{ asset('images/home/support-road-engineering.avif') }}" type="image/avif">
                        <source srcset="{{ asset('images/home/support-road-engineering.webp') }}" type="image/webp">
                        <img src="{{ asset('images/home/support-road-engineering.webp') }}" width="960" height="536" alt="Transport safety instructors reviewing a road network diagram and training plan" decoding="async">
                    </picture>
                </figure>
                <a class="btn-secondary mt-6" href="{{ route('registration.status') }}">Track Registration<x-heroicon-o-arrow-right aria-hidden="true"/></a>
            </div>
            <div class="miros-faq">
                <details><summary>Can I register on behalf of my organization?<x-heroicon-o-plus aria-hidden="true"/></summary><p>@if(\App\Models\CompanyCoordinator::supportsCompanyPortalSchema())Yes. First-time company representatives can <a class="text-link" href="{{ route('company.register') }}">register a company account</a> with their own login password for MIROS approval, and approved coordinators can manage employees and bookings in the <a class="text-link" href="{{ route('company.login') }}">Company Portal</a>. Employees booking a single session from the public schedule can still declare company sponsorship without creating a password. Company bookings are subject to review.@else Yes. Choose an open session on the <a class="text-link" href="{{ route('trainings.index') }}">Training Programmes</a> page and select company sponsorship during registration, or <a class="text-link" href="#contact">contact the MIROS Training Secretariat</a> for group booking assistance. Company bookings are subject to review.@endif</p></details>
                <details><summary>Does submitting a registration confirm my place?<x-heroicon-o-plus aria-hidden="true"/></summary><p>Check the status and next steps on your confirmation page. A pending registration still needs the indicated review or payment step. Save your reference and the private access code for individual bookings.</p></details>
                <details><summary>How do I track my registration?<x-heroicon-o-plus aria-hidden="true"/></summary><p>Open <a class="text-link" href="{{ route('registration.status') }}">Track Registration</a> and enter the reference and private access code shown on your individual confirmation. If you lost the code or registered before codes were introduced, contact the Training Secretariat for identity verification.</p></details>
                <details><summary>How do I access my certificate?<x-heroicon-o-plus aria-hidden="true"/></summary><p>Once MIROS issues a certificate, use the separate verification process on <a class="text-link" href="{{ route('certificates.my') }}">My Certificates</a>. Approved company coordinators can access authorized certificates through the Company Portal.</p></details>
                <details><summary>Is online payment available?<x-heroicon-o-plus aria-hidden="true"/></summary><p>@if(! \App\Services\Payment\PaymentService::isCheckoutAvailable())Online payment is currently unavailable. Review the payment information on your registration and contact the training administrator if you need assistance.@else Payment options are shown with your registration when available. Follow the instructions displayed for your booking.@endif</p></details>
            </div>
        </div>
    </section>
    @if(!empty(trim((string) ($company['company.about'] ?? ''))))
        <section id="about" class="section-space home-about-band" aria-labelledby="about-title">
            <div class="page-container">
                <div class="home-info-card">
                    <p class="home-section-kicker">Institutional overview</p>
                    <h2 id="about-title" class="section-title">About the training provider</h2>
                    <p class="mt-4 max-w-3xl whitespace-pre-line text-[var(--color-ink-2)]">{{ $company['company.about'] }}</p>
                </div>
            </div>
        </section>
    @endif
    <section id="contact" class="section-space home-contact-band" aria-labelledby="contact-title">
        <div class="page-container miros-contact"><div><p class="home-section-kicker">Direct assistance</p><h2 id="contact-title" class="section-title">Need help with your training?</h2><p class="section-subtitle">Keep your registration reference handy when contacting the training team.</p></div><div class="miros-contact-card">
            @if(!empty($company['company.contact_info']))<p class="whitespace-pre-line break-words" data-test="home-contact-assistance">{{ $company['company.contact_info'] }}</p>@endif
            @if(!empty($company['company.email']))<a class="text-link" href="mailto:{{ $company['company.email'] }}">{{ $company['company.email'] }}</a>@endif
            @if(!empty($company['company.phone']))<a class="text-link" href="tel:{{ $company['company.phone'] }}">{{ $company['company.phone'] }}</a>@endif
            @if(!empty($company['company.location']))<address class="not-italic">{{ $company['company.location'] }}</address>@endif
            @if(!empty($company['company.name']) && $company['company.name'] !== config('app.name'))<p class="mt-3">Training provider: {{ $company['company.name'] }}</p>@endif
        </div></div>
    </section>
</x-public-layout>
