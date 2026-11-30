<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Exceptions\BookingException;
use App\Models\Company;
use App\Models\CompanyCoordinator;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\TrainingWaitlistEntry;
use App\Models\User;
use App\Services\TrainingWaitlistService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrainingWaitlistTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_individual_waitlist_is_idempotent_and_only_the_owner_can_open_an_unexpired_offer(): void
    {
        $training = Training::factory()->published()->create();
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 1, 'status' => 'open']);
        $occupant = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed', 'seat_count' => 1]);
        $customer = User::factory()->create();
        $customer->assignRole(StaffRole::Participant);
        $other = User::factory()->create();
        $other->assignRole(StaffRole::Participant);
        $this->actingAs($customer, 'individual');

        $this->post(route('training-waitlist.join', $session))->assertRedirect();
        $this->post(route('training-waitlist.join', $session))->assertRedirect();
        $entry = TrainingWaitlistEntry::sole();
        $staff = $this->staff();
        try {
            TrainingWaitlistService::offer($entry, $staff, 2);
            $this->fail('A full session must not send an offer.');
        } catch (BookingException) {
            $this->assertNull($entry->fresh()->offer_expires_at);
        }

        $occupant->update(['status' => 'cancelled']);
        TrainingWaitlistService::offer($entry, $staff, 2);

        $invite = route('training-waitlist.invitation', $entry);
        $this->actingAs($other, 'individual')->get($invite)->assertNotFound();
        $this->actingAs($customer, 'individual')->get($invite)
            ->assertRedirect(route('trainings.register', [$training->slug, $session->id]));
        $this->assertSame(1, $session->fresh()->availableSeats());
        $this->travel(3)->hours();
        $this->get($invite)->assertGone();
    }

    public function test_company_waitlist_invitation_requires_room_for_the_full_group(): void
    {
        $training = Training::factory()->published()->create();
        $session = TrainingSession::factory()->for($training)->create(['capacity' => 4, 'status' => 'open']);
        $occupant = Registration::factory()->for($session, 'session')->create(['status' => 'confirmed', 'seat_count' => 2]);
        $coordinator = CompanyCoordinator::create([
            'company_id' => Company::factory()->verified()->create()->id,
            'user_id' => User::factory()->create()->id, 'role' => 'primary_coordinator',
            'status' => 'approved', 'is_primary' => true, 'position' => 'Training coordinator',
        ]);
        $staff = $this->staff();

        $this->actingAs($coordinator->user, 'company')->post(route('company.waitlist.join', $session), ['quantity' => 3])->assertRedirect();
        $entry = TrainingWaitlistEntry::sole();
        $this->assertSame(3, $entry->quantity);
        try {
            TrainingWaitlistService::offer($entry, $staff, 2);
            $this->fail('Invitations must fit the full group.');
        } catch (BookingException) {
            $this->assertNull($entry->fresh()->offer_expires_at);
        }

        $occupant->update(['status' => 'cancelled']);
        TrainingWaitlistService::offer($entry, $staff, 2);
        $this->get(route('company.waitlist.invitation', $entry))->assertRedirect(route('company.trainings.register-session', $session));
        $this->assertSame(4, $session->fresh()->availableSeats());
    }
}
