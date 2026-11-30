<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Livewire\PublicTrainingRegistration;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\BookingService;
use App\Services\Payment\ReceiptService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PostAuditRegistrationPrivacyTest extends TestCase
{
    use DatabaseTransactions;

    #[TestWith([false, false])]
    #[TestWith([true, false])]
    #[TestWith([true, true])]
    public function test_confirmation_only_contains_this_bookings_submitted_profile(bool $existingEmail, bool $company): void
    {
        $session = $this->openSession();
        $existing = $existingEmail ? Participant::factory()->create(['email' => 'private-person@example.test', 'full_name' => 'Protected Previous Name', 'job_title' => 'Protected Previous Department', 'phone' => '+60111111111', 'id_number' => 'Protected ID']) : null;
        $original = $existing?->fresh()->getRawOriginal();
        $submitted = ['full_name' => 'Submitted Current Name', 'email' => 'private-person@example.test', 'job_title' => 'Submitted Current Job', 'phone' => '+60123456789', 'id_number' => 'Submitted ID'];
        $participants = $company ? [$submitted, ['full_name' => 'Second Submitted Learner', 'email' => 'second-person@example.test', 'phone' => '+60123456789']] : [$submitted];
        $form = Livewire::test(PublicTrainingRegistration::class, ['training' => $session->training, 'session' => $session])
            ->set('participants', $participants)->set('sponsorship', $company ? 'company' : 'self')
            ->set('company', ['name' => 'Fictional New Company', 'registration_number' => 'STAGE1-PRIVACY', 'billing_email' => 'billing@example.test', 'contact_person' => 'Fictional Coordinator', 'phone' => '+60123456789'])
            ->set('termsAccepted', true)->set('privacyAccepted', true)->call('submit')->assertHasNoErrors();
        if ($company) {
            $form->assertRedirect(route('company.trainings.register-session', $session));
            $this->assertDatabaseMissing('registrations', ['training_session_id' => $session->id]);
            $this->assertSame($original, $existing->fresh()->getRawOriginal());

            return;
        }
        $registration = Registration::where('training_session_id', $session->id)->sole();
        $this->get(route('trainings.registration-confirmation', $registration->reference))->assertOk()
            ->assertSee('Submitted Current Name')->assertSee('Submitted Current Job')
            ->assertDontSee('Protected Previous Name')->assertDontSee('Protected Previous Department')->assertDontSee('Protected ID');
        $this->assertSame(count($participants), $registration->seat_count);
        $profile = $registration->registrationParticipants()->firstOrFail()->participant;
        $this->assertSame('Submitted Current Name', $profile->full_name);
        $this->assertSame('Submitted Current Job', $profile->job_title);
        $this->assertNull($profile->user_id);
        if ($existing) {
            $this->assertNotSame($existing->id, $profile->id);
            $this->assertSame($original, $existing->fresh()->getRawOriginal());
            $this->actingAs($this->staff(StaffRole::RegistrationStaff))->get('/admin/participants/'.$existing->id)->assertOk()->assertSee('Protected Previous Name');
        }
    }

    public function test_booking_with_a_staff_email_does_not_change_the_existing_account_or_roles(): void
    {
        $staff = $this->staff(StaffRole::FinanceStaff);
        $attributes = $staff->fresh()->getRawOriginal();
        $roles = $staff->getRoleNames()->all();
        $session = $this->openSession();
        $registration = BookingService::book(['session_id' => $session->id, 'sponsorship' => 'self', 'terms_accepted' => true, 'participants' => [['full_name' => 'Unverified Submitted Name', 'email' => $staff->email, 'job_title' => 'Unverified Job']]]);
        $this->assertSame($attributes, $staff->fresh()->getRawOriginal());
        $this->assertSame($roles, $staff->fresh()->getRoleNames()->all());
        $this->get(route('trainings.registration-confirmation', $registration->reference))->assertRedirect(route('registration.status'));
    }

    public function test_retries_reuse_the_booking_without_replacing_any_profile(): void
    {
        $session = $this->openSession();
        $data = ['session_id' => $session->id, 'sponsorship' => 'self', 'terms_accepted' => true, 'idempotency_key' => 'stage1-profile-retry', 'participants' => [['full_name' => 'Original Submission', 'email' => 'retry-person@example.test']]];
        $first = BookingService::book($data);
        $data['participants'][0]['full_name'] = 'Different Retry Name';
        $retry = BookingService::book($data);
        $this->assertSame($first->id, $retry->id);
        $this->assertSame('Original Submission', $retry->registrationParticipants()->sole()->participant->full_name);
        $this->assertSame(1, Participant::where('email', 'retry-person@example.test')->count());
    }

    public function test_current_booking_receipt_does_not_disclose_a_previous_accounts_name(): void
    {
        Storage::fake('local');
        User::factory()->create(['name' => 'Protected Account Name', 'email' => 'receipt-person@example.test']);
        $session = $this->openSession();
        $registration = BookingService::book(['session_id' => $session->id, 'sponsorship' => 'self', 'terms_accepted' => true, 'participants' => [['full_name' => 'Submitted Receipt Name', 'email' => 'receipt-person@example.test']]]);
        $payment = Payment::factory()->for($registration, 'registration')->create(['status' => 'succeeded', 'amount_cents' => 5000]);
        $receipt = ReceiptService::generateReceipt($payment);
        $pdf = Storage::disk('local')->get($receipt->file_path);
        $this->assertStringContainsString('Submitted Receipt Name', $pdf);
        $this->assertStringNotContainsString('Protected Account Name', $pdf);
    }

    private function openSession(): TrainingSession
    {
        $training = Training::factory()->create(['status' => 'published', 'fee_cents' => 0]);

        return TrainingSession::factory()->for($training)->create(['status' => 'open', 'capacity' => 10, 'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(10)->addHours(4), 'registration_deadline' => now()->addDays(5)]);
    }
}
