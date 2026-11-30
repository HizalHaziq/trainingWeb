<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Company;
use App\Models\NotificationOutbox;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class IndividualAccountTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_verified_email_creates_an_individual_account_and_the_link_is_single_use(): void
    {
        Mail::fake();
        $this->post(route('individual.request-link'), ['email' => 'first-learner@example.test'])->assertRedirect();
        $notice = NotificationOutbox::where('recipient_email', 'first-learner@example.test')->sole();
        $url = Crypt::decryptString($notice->payload['encrypted_link']);
        $this->get($url)->assertOk()->assertSee('Confirm sign-in');
        $this->assertGuest('individual');
        $this->post($url)->assertRedirect(route('individual.dashboard'));
        $user = User::where('email', 'first-learner@example.test')->sole();
        $this->assertAuthenticatedAs($user, 'individual');
        $this->assertGuest('web');
        $this->assertTrue($user->hasRole(StaffRole::Participant));
        $this->assertNotNull($user->email_verified_at);
        $this->post(route('individual.sign-out'))->assertRedirect(route('individual.sign-in'));
        $this->post($url)->assertRedirect(route('individual.sign-in'));
        $this->assertGuest('individual');
    }

    public function test_dashboard_and_payment_links_are_scoped_to_the_account(): void
    {
        $user = User::factory()->create();
        $user->assignRole(StaffRole::Participant);
        $own = Registration::factory()->for($user)->create(['sponsorship' => 'self']);
        $other = Registration::factory()->create(['sponsorship' => 'self']);
        $corporate = Registration::factory()->for($user)->create(['sponsorship' => 'company', 'company_id' => Company::factory()]);

        $this->actingAs($user, 'individual')->get(route('individual.dashboard'))->assertOk()
            ->assertSee($own->reference)->assertDontSee($other->reference)->assertDontSee($corporate->reference);
        $this->get(route('payments.checkout', $other->reference))->assertRedirect(route('registration.status'));
        $this->get(route('payments.checkout', $own->reference))->assertOk();
        $this->patch(route('individual.profile'), ['name' => 'Updated Participant', 'email' => 'forged@example.test'])->assertRedirect();
        $this->assertSame('Updated Participant', $user->fresh()->name);
        $this->assertSame($user->email, $user->fresh()->email);
    }
}
