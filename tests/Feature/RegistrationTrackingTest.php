<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\StaffRole;
use App\Filament\Resources\Registrations\RegistrationResource;
use App\Livewire\PublicTrainingRegistration;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\RegistrationAccessService;
use Illuminate\Database\Schema\Grammars\MySqlGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Mockery;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class RegistrationTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_tracking_and_company_entry_points_are_available_without_email(): void
    {
        config(['mail.default' => 'log']);

        $this->get(route('registration.status'))->assertOk()
            ->assertSee('Track Your Training Registration')
            ->assertSee('Private access code')
            ->assertSee(route('company.login'))
            ->assertDontSee('Request secure access')
            ->assertDontSee('Email delivery is currently unavailable')
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Frame-Options', 'DENY');
        $this->get(route('company.login'))->assertOk()->assertSee('Coordinator Login Email');
        $this->get(route('company.register'))->assertOk();
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
    }

    public function test_tracking_page_explains_pending_activation_when_the_credential_table_is_missing(): void
    {
        $connection = DB::connection();
        $connection->getSchemaBuilder();
        $originalGrammar = $connection->getSchemaGrammar();
        $grammar = Mockery::mock(MySqlGrammar::class, [$connection])->makePartial();
        $grammar->shouldReceive('compileTableExists')->with(null, 'registration_access_credentials')->andReturn('select 0');
        $connection->setSchemaGrammar($grammar);
        try {
            $this->get(route('registration.status'))->assertOk()
                ->assertSee('Online tracking is awaiting activation.')
                ->assertDontSee('View Registration');
            $this->post(route('registration.status.access'), [
                'reference' => 'REG-00000000000000000000000001',
                'access_code' => str_repeat('A', 48),
            ])->assertServiceUnavailable();
        } finally {
            $connection->setSchemaGrammar($originalGrammar);
        }
    }

    #[TestWith(['REG-INVALID', null, ['reference', 'access_code']])]
    #[TestWith([null, 'not a code', ['reference', 'access_code']])]
    #[TestWith(['REG-00000000000000000000000001', 'wrong', ['access_code']])]
    public function test_invalid_format_does_not_flash_the_submitted_code(?string $reference, ?string $code, array $errors): void
    {
        $this->post(route('registration.status.access'), ['reference' => $reference, 'access_code' => $code])
            ->assertRedirect(route('registration.status'))
            ->assertSessionHasErrors($errors)
            ->assertSessionMissingInput('access_code')
            ->assertSessionMissing(RegistrationAccessService::SESSION_KEY);
    }

    public function test_public_booking_reveals_its_code_once_after_booking_and_preserves_the_payment_hold(): void
    {
        $training = Training::factory()->published()->create(['fee_cents' => 12000])->refresh();
        $session = TrainingSession::factory()->for($training)->create(['status' => 'open', 'fee_cents' => 12000]);

        Livewire::test(PublicTrainingRegistration::class, compact('training', 'session'))
            ->assertDontSee('Save your private access details')
            ->set('participants', [['full_name' => 'Fixture Participant', 'email' => 'tracker@example.test', 'phone' => '+60123456789']])
            ->set('termsAccepted', true)
            ->set('privacyAccepted', true)
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDontSee('Save your private access details');

        $registration = Registration::where('training_session_id', $session->id)->sole();
        $this->assertDatabaseMissing('registration_access_credentials', ['registration_id' => $registration->id]);
        $url = route('trainings.registration-confirmation', $registration->reference);
        $confirmation = $this->get($url)->assertOk()
            ->assertSee($registration->reference)
            ->assertSee('Copy Access Details')
            ->assertSee('Print access details')
            ->assertHeader('Cache-Control', 'no-store, private');
        $code = $confirmation->viewData('accessCode');
        $this->assertMatchesRegularExpression('/\A[0-9A-F]{8}(?:-[0-9A-F]{8}){5}\z/', $code);

        $credential = $registration->accessCredential()->sole();
        $this->assertMatchesRegularExpression('/\A[0-9a-f]{64}\z/', $credential->verifier);
        $this->assertStringNotContainsString($code, json_encode($credential->getAttributes()));
        $this->assertStringNotContainsString($code, serialize(session()->all()));
        $this->assertStringNotContainsString($code, $url);
        $this->assertDatabaseHas('audit_logs', ['event' => 'registration.tracking_access_issued', 'subject_id' => $registration->id]);
        $this->assertDatabaseHas('payments', ['registration_id' => $registration->id, 'amount_cents' => 12000, 'status' => 'pending']);
        $this->assertDatabaseHas('seat_reservations', ['registration_id' => $registration->id, 'status' => 'held']);

        $this->get($url)->assertOk()->assertDontSee($code);
        $this->get(route('payments.checkout', $registration->reference))->assertOk();
        $this->flushSession();
        $this->get($url)->assertRedirect(route('registration.status'))->assertDontSee($code);

        $this->access($registration, strtolower(str_replace('-', '', $code)))->assertRedirect(route('registration.status.result'));
        $this->get(route('registration.status.result'))->assertOk()->assertSee('Awaiting payment')->assertSee('Pending');
    }

    public function test_tracking_regenerates_the_session_and_only_grants_read_access_to_one_registration(): void
    {
        $registration = $this->individualRegistration();
        $other = Registration::factory()->for($registration->user, 'user')->create();
        $code = RegistrationAccessService::issueForNewBooking($registration);
        $otherCode = RegistrationAccessService::issueForNewBooking($other);
        $this->withSession(['session_marker' => true]);
        $oldId = session()->getId();

        $this->access($registration, $otherCode)->assertRedirect(route('registration.status'))
            ->assertSessionMissing(RegistrationAccessService::SESSION_KEY);
        $this->access($registration, $code)->assertRedirect(route('registration.status.result'))
            ->assertSessionMissing('verified_status_email')
            ->assertSessionMissing('verified_certificate_access')
            ->assertSessionMissing('registration_confirmed_'.$registration->reference);
        $this->assertNotSame($oldId, session()->getId());

        $this->get(route('registration.status.result', ['reference' => $other->reference]))
            ->assertOk()->assertSee($registration->reference)->assertSee($registration->session->training->title)
            ->assertSee($registration->session->displaySchedule())->assertDontSee($other->reference)
            ->assertDontSee($registration->registrationParticipants()->sole()->participant->full_name)
            ->assertDontSee($code)->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('certificates.my'))->assertOk()->assertSee('Request secure access');
        $this->get(route('trainings.registration-confirmation', $other->reference))->assertRedirect(route('registration.status'));
        $this->get(route('payments.checkout', $registration->reference))->assertRedirect(route('registration.status'));
        $this->post(route('payments.initiate', $registration->reference))->assertRedirect(route('registration.status'));

        $this->post(route('registration.status.clear'))->assertRedirect(route('registration.status'));
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
    }

    public function test_tracking_result_shows_certificate_availability_without_exposing_participant_pii(): void
    {
        $registration = $this->individualRegistration(['status' => 'completed']);
        $rp = $registration->registrationParticipants()->sole();
        $certificate = Certificate::create([
            'registration_participant_id' => $rp->id,
            'training_session_id' => $registration->training_session_id,
            'training_id' => $registration->session->training_id,
            'participant_id' => $rp->participant_id,
            'approved_by' => $this->staff(StaffRole::TrainingAdministrator)->id,
            'number' => 'CERT-2026-TRACK-001',
            'file_path' => 'certificates/track-001.pdf',
            'status' => CertificateStatus::Valid,
            'issued_at' => now(),
        ]);

        $code = RegistrationAccessService::issueForNewBooking($registration);
        $this->access($registration, $code)->assertRedirect(route('registration.status.result'));

        $this->get(route('registration.status.result'))
            ->assertOk()
            ->assertSee('Issued ('.$certificate->number.')')
            ->assertSee(route('certificates.my'))
            ->assertDontSee($rp->participant->full_name)
            ->assertDontSee($rp->participant->email);
    }

    public function test_expired_codes_and_expired_sessions_require_new_verification(): void
    {
        $registration = $this->individualRegistration();
        $code = RegistrationAccessService::issueForNewBooking($registration);

        $this->access($registration, $code)->assertRedirect(route('registration.status.result'));
        $this->travel(16)->minutes();
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
        $this->access($registration, $code)->assertRedirect(route('registration.status.result'));

        $this->travel(1)->year();
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
        $this->access($registration, $code)->assertRedirect(route('registration.status'))->assertSessionHas('error');
    }

    public function test_unknown_invalid_company_and_historical_references_are_indistinguishable(): void
    {
        $individual = $this->individualRegistration();
        RegistrationAccessService::issueForNewBooking($individual);
        $company = $this->individualRegistration(['sponsorship' => 'company', 'company_id' => Company::factory()->create()->id]);
        $historical = $this->individualRegistration();
        $missing = Registration::factory()->make(['reference' => 'REG-00000000000000000000000001']);
        $error = null;

        foreach ([$individual, $company, $historical, $missing] as $registration) {
            $this->access($registration, str_repeat('A', 48))
                ->assertRedirect(route('registration.status'))
                ->assertSessionMissing(RegistrationAccessService::SESSION_KEY)
                ->assertSessionHas('error')
                ->assertSessionMissingInput('access_code');
            $error ??= session('error');
            $this->assertSame($error, session('error'));
        }
        $this->assertNull(RegistrationAccessService::issueForNewBooking($company));
        $this->assertNull(RegistrationAccessService::issueForNewBooking($this->individualRegistration(['seat_count' => 2])));
        $this->assertDatabaseMissing('registration_access_credentials', ['registration_id' => $historical->id]);
    }

    public function test_attempt_limits_cover_one_ip_and_one_reference_across_ips(): void
    {
        $first = Registration::factory()->make(['reference' => 'REG-00000000000000000000000001']);
        $second = Registration::factory()->make(['reference' => 'REG-00000000000000000000000002']);

        for ($attempt = 1; $attempt <= 8; $attempt++) {
            $this->access($first, str_repeat('A', 48))->assertRedirect();
        }
        $this->access($first, str_repeat('A', 48))->assertTooManyRequests()->assertHeader('Retry-After');
        $this->access($second, str_repeat('A', 48))->assertTooManyRequests();

        for ($attempt = 1; $attempt <= 4; $attempt++) {
            $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.'.$attempt]);
            $this->access($first, str_repeat('A', 48))->assertRedirect();
        }
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10']);
        $this->access($first, str_repeat('A', 48))->assertTooManyRequests();
        $this->access($second, str_repeat('A', 48))->assertRedirect();
    }

    public function test_authorized_staff_can_issue_replace_and_revoke_after_verified_recovery(): void
    {
        $registration = $this->individualRegistration();
        $staff = $this->staff(StaffRole::RegistrationStaff);
        $url = route('staff.registration-tracking.update', $registration);
        $payload = ['operation' => 'issue', 'revision' => null, 'case_reference' => 'RECOVERY-103'];

        $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
        $this->actingAs($this->staff(StaffRole::FinanceStaff))->post($url, $payload)->assertForbidden();
        $this->actingAs($staff)->get(RegistrationResource::getUrl('view', ['record' => $registration], panel: 'admin'))
            ->assertOk()->assertSee('Manage tracking access');
        $this->actingAs($staff)->get($url)->assertOk()->assertSee('Manage tracking access');
        $this->post($url, $payload)->assertSessionHasErrors('identity_verified');
        $this->assertDatabaseCount('registration_access_credentials', 0);
        $payload['identity_verified'] = '1';
        $issued = $this->post($url, $payload)->assertCreated()->assertHeader('Cache-Control', 'no-store, private');
        $firstCode = $issued->viewData('accessCode');
        $firstRevision = $registration->accessCredential()->sole()->revision;
        $this->get($url)->assertOk()->assertDontSee($firstCode);
        $this->post($url, $payload)->assertConflict();
        $this->access($registration, $firstCode)->assertRedirect(route('registration.status.result'));

        $payload['revision'] = $firstRevision;
        $replacement = $this->post($url, $payload)->assertCreated()->viewData('accessCode');
        $this->assertNotSame($firstCode, $replacement);
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
        $this->access($registration, $firstCode)->assertRedirect(route('registration.status'));
        $this->access($registration, $replacement)->assertRedirect(route('registration.status.result'));

        $payload['operation'] = 'revoke';
        $payload['revision'] = $registration->accessCredential()->sole()->revision;
        unset($payload['identity_verified']);
        $this->post($url, $payload)->assertRedirect(route('staff.registration-tracking.show', $registration));
        $this->get(route('registration.status.result'))->assertRedirect(route('registration.status'));
        $this->access($registration, $replacement)->assertRedirect(route('registration.status'));

        $events = DB::table('audit_logs')->where('subject_type', Registration::class)->where('subject_id', $registration->id)
            ->where('user_id', $staff->id)->orderBy('id')->get();
        $this->assertSame(['registration.tracking_access_issued', 'registration.tracking_access_replaced', 'registration.tracking_access_revoked'], $events->pluck('event')->all());
        $this->assertStringContainsString('RECOVERY-103', $events->first()->metadata);
        $this->assertStringNotContainsString($firstCode, $events->toJson());
        $this->assertStringNotContainsString($replacement, $events->toJson());

        $companyBooking = $this->individualRegistration(['sponsorship' => 'company', 'company_id' => Company::factory()->create()->id]);
        $this->post(route('staff.registration-tracking.update', $companyBooking), $payload)->assertForbidden();
    }

    private function individualRegistration(array $attributes = []): Registration
    {
        $registration = Registration::factory()->create($attributes + ['sponsorship' => 'self']);
        $registration->registrationParticipants()->create([
            'participant_id' => Participant::factory()->create()->id,
            'fee_cents' => $registration->total_cents,
        ]);

        return $registration;
    }

    private function access(Registration $registration, string $code): TestResponse
    {
        return $this->post(route('registration.status.access'), ['reference' => $registration->reference, 'access_code' => $code]);
    }
}
