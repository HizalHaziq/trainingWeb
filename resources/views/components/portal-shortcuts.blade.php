<section class="portal-shortcuts portal-pattern" aria-label="Training services">
    <div class="page-container portal-shortcut-grid">
        <div class="portal-shortcut-column">
            <span class="portal-service-icon"><x-heroicon-o-academic-cap aria-hidden="true"/></span>
            <h2>Training programmes</h2>
            <a href="{{ route('trainings.index') }}">Browse training courses</a>
            <a href="{{ route('home') }}#upcoming">Upcoming training</a>
            <a href="{{ route('home') }}#categories">Training categories</a>
        </div>
        <div class="portal-shortcut-column">
            <span class="portal-service-icon"><x-heroicon-o-clipboard-document-check aria-hidden="true"/></span>
            <h2>Registration services</h2>
            <a href="{{ route('trainings.index') }}">Choose a course to register</a>
            <a href="{{ route('home') }}#registration-steps">Individual &amp; company bookings</a>
            <a href="{{ route('registration.status') }}">Check registration status</a>
        </div>
        <div class="portal-shortcut-column">
            <span class="portal-service-icon"><x-heroicon-o-chat-bubble-left-right aria-hidden="true"/></span>
            <h2>Information &amp; support</h2>
            <a href="{{ route('home') }}#upcoming">Training schedule</a>
            <a href="{{ route('certificates.my') }}">My certificates</a>
            <a href="{{ route('home') }}#contact">Contact our team</a>
        </div>
    </div>
</section>
