<x-public-layout :title="$page === 'privacy' ? 'Privacy information' : 'Terms of use'">
    <section class="page-container py-10 lg:py-14">
        <div class="mx-auto max-w-3xl card-surface p-6 sm:p-10">
            <nav class="breadcrumb-nav mb-5" aria-label="Breadcrumb"><a class="text-link" href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>{{ $page === 'privacy' ? 'Privacy information' : 'Terms of use' }}</span></nav>
            <h1 class="text-3xl font-bold tracking-tight text-[var(--color-ink)]">{{ $page === 'privacy' ? 'Privacy information' : 'Terms of use' }}</h1>
            <div class="rich-content mt-7 border-t border-[var(--color-rule)] pt-7">
                @if($page === 'privacy')
                    <h2>About this portal</h2>
                    <p>{{ config('app.name') }} provides access to training programmes, schedules, registration services, and participant certificate verification.</p>
                    <h2>Information used for registration</h2>
                    <p>Visitors can browse training programmes and schedules without creating an account. Registration forms collect the participant, contact and sponsorship information needed to process a booking. Registration and certificate records require verified access.</p>
                    <h2>Cookies and access</h2>
                    <p>Staff authentication uses session cookies. The staff workspace is restricted to authorized accounts, and authentication activity is recorded for access management.</p>
                    <h2>Services and privacy</h2>
                    <p>{{ in_array(config('mail.default'), ['array', 'log'], true) ? 'Automated email delivery is currently unavailable.' : 'Transactional email notifications are sent to the address provided during registration.' }} {{ \App\Services\Payment\PaymentService::isCheckoutAvailable() ? 'Stripe test checkout is available for eligible registrations. No real money is charged.' : 'Online payment is currently unavailable.' }} Please review your registration instructions or contact the training team if you need assistance.</p>
                @else
                    <h2>Programme information</h2>
                    <p>Programme schedules, fees, instructors, locations and session dates are published on the programme pages. Please review entry requirements and session details before submitting a registration.</p>
                    <h2>Registration and confirmation</h2>
                    <p>Browsing does not create a booking. Submitting a registration may reserve seats and begin the payment or company approval steps. A submitted registration is not a confirmed booking until the displayed registration status says Confirmed.</p>
                    <h2>Payments and availability</h2>
                    <p>{{ \App\Services\Payment\PaymentService::isCheckoutAvailable() ? 'Eligible registrations can use Stripe test checkout. No real money is charged. Payment must be verified before a paid booking is confirmed.' : 'Online payment is currently unavailable. Please follow the payment instructions provided with your registration.' }} Seat availability is checked again when a registration is submitted.</p>
                    <h2>Training terms and assistance</h2>
                    <p>Please retain your registration reference for any enquiries regarding schedules, registrations or certificate issuance.</p>
                @endif
            </div>
            <div class="mt-8 border-t border-[var(--color-rule)] pt-5"><a class="text-link" href="{{ route('home') }}"><x-heroicon-o-arrow-left class="size-4" aria-hidden="true" />Return home</a></div>
        </div>
    </section>
</x-public-layout>
