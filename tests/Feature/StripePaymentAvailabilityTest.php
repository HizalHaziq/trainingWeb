<?php

namespace Tests\Feature;

use App\Services\RegistrationAccessService;
use Illuminate\Support\Facades\URL;
use PHPUnit\Framework\Attributes\TestWith;

class StripePaymentAvailabilityTest extends StripeTestCase
{
    public function test_confirmation_guidance_matches_the_checkout_gate(): void
    {
        $registration = $this->registration();
        $this->withSession(['registration_confirmed_'.$registration->reference => true]);

        $this->get(route('trainings.registration-confirmation', $registration->reference))
            ->assertOk()->assertSee('complete Stripe TEST checkout')->assertDontSee('Online payment is currently unavailable.');
        config(['payment.external_payments_enabled' => false]);
        $this->get(route('trainings.registration-confirmation', $registration->reference))
            ->assertOk()->assertSee('Online payment is currently unavailable.');
    }

    public function test_status_guidance_matches_the_checkout_gate(): void
    {
        $registration = $this->registration();
        $code = RegistrationAccessService::issueForNewBooking($registration);
        $this->post(route('registration.status.access'), ['reference' => $registration->reference, 'access_code' => $code])
            ->assertRedirect(route('registration.status.result'));

        $this->get(route('registration.status.result'))->assertOk()->assertSee('available online checkout')
            ->assertDontSee('Online payment is currently unavailable.')
            ->assertDontSee(route('payments.checkout', $registration->reference));
        config(['payment.external_payments_enabled' => false]);
        $this->get(route('registration.status.result'))->assertOk()->assertSee('Online payment is currently unavailable.');
    }

    #[TestWith(['privacy'])]
    #[TestWith(['terms'])]
    public function test_service_information_matches_the_checkout_gate(string $page): void
    {
        $this->get(route('information', $page))->assertOk()->assertSee('No real money is charged.')
            ->assertDontSee('Online payment is currently unavailable.');
        config(['payment.external_payments_enabled' => false]);
        $this->get(route('information', $page))->assertOk()->assertSee('Online payment is currently unavailable.');
    }

    public function test_checkout_page_shows_multiday_schedule_and_styled_unavailable_notice(): void
    {
        $registration = $this->registration();
        $registration->session->update([
            'registration_deadline' => '2026-11-27 15:00:00',
            'starts_at' => '2026-11-28 15:00:00',
            'ends_at' => '2026-11-28 18:00:00',
        ]);
        config(['payment.external_payments_enabled' => false]);

        $url = URL::temporarySignedRoute('payments.checkout', now()->addHour(), ['reference' => $registration->reference]);

        $this->get($url)
            ->assertOk()
            ->assertSee('28 Nov 2026, 23:00 – 29 Nov 2026, 02:00 MYT')
            ->assertSee('Online payment is currently unavailable.')
            ->assertDontSee('<p role="status">Online payment is currently unavailable.</p>', false);
    }
}
