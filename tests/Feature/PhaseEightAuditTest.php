<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\RegistrationStatus;
use App\Enums\StaffRole;
use App\Http\Controllers\CertificateVerificationController;
use App\Mail\CertificateIssuedMail;
use App\Mail\CertificateRevokedMail;
use App\Mail\PaymentFailedMail;
use App\Mail\PaymentReceivedMail;
use App\Models\Certificate;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingCategory;
use App\Models\TrainingSession;
use App\Models\User;
use App\Models\Venue;
use App\Services\CertificatePdfService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PhaseEightAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (Role::count() === 0) {
            $this->seed(RolePermissionSeeder::class);
        }
    }

    public function test_security_headers_are_present_on_web_requests(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $adminResponse = $this->get('/admin/login');
        $adminResponse->assertStatus(200);
        $adminResponse->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_admin_authentication_and_unauthorized_redirect(): void
    {
        $guestResponse = $this->get('/admin');
        $guestResponse->assertRedirect('/admin/login');

        $participant = User::factory()->create([
            'email' => 'participant_test_p8@example.test',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $participant->assignRole(StaffRole::Participant);

        $authResponse = $this->actingAs($participant)->get('/admin');
        $authResponse->assertStatus(403);
    }

    public function test_role_permission_isolation_for_finance_staff(): void
    {
        $financeUser = User::factory()->create([
            'email' => 'finance_test_p8@example.test',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $financeUser->assignRole(StaffRole::FinanceStaff);

        $this->actingAs($financeUser);

        // Permitted
        $this->get('/admin/payments')->assertStatus(200);

        // Denied or retired
        $this->get('/admin/trainings')->assertStatus(403);
        $this->get('/admin/certificates')->assertStatus(403);
        $this->get('/admin/attendance')->assertStatus(404);
        $this->get('/admin/website-settings')->assertStatus(403);
    }

    public function test_role_permission_isolation_for_training_admin(): void
    {
        $trainingUser = User::factory()->create([
            'email' => 'training_admin_test_p8@example.test',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $trainingUser->assignRole(StaffRole::TrainingAdministrator);

        $this->actingAs($trainingUser);

        // Permitted
        $this->get('/admin/trainings')->assertStatus(200);
        $this->get('/admin/certificates')->assertStatus(200);
        $this->get('/admin/completions')->assertStatus(200);

        // Retired
        $this->get('/admin/attendance')->assertStatus(404);

        // Denied
        $this->get('/admin/payments')->assertStatus(403);
    }

    public function test_role_permission_isolation_for_registration_staff(): void
    {
        $regUser = User::factory()->create([
            'email' => 'reg_staff_test_p8@example.test',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
        $regUser->assignRole(StaffRole::RegistrationStaff);

        $this->actingAs($regUser);

        // Permitted
        $this->get('/admin/registrations')->assertStatus(200);
        $this->get('/admin/participants')->assertStatus(200);

        // Denied
        $this->get('/admin/payments')->assertStatus(403);
        $this->get('/admin/certificates')->assertStatus(403);
        $this->get('/admin/website-settings')->assertStatus(403);
    }

    public function test_inactive_and_unverified_staff_cannot_access_admin(): void
    {
        $inactiveSuper = User::factory()->create([
            'email' => 'inactive_super_p8@example.test',
            'is_active' => false,
            'email_verified_at' => now(),
        ]);
        $inactiveSuper->assignRole(StaffRole::SuperAdministrator);

        $this->actingAs($inactiveSuper)->get('/admin')->assertStatus(403);

        $unverifiedSuper = User::factory()->create([
            'email' => 'unverified_super_p8@example.test',
            'is_active' => true,
            'email_verified_at' => null,
        ]);
        $unverifiedSuper->assignRole(StaffRole::SuperAdministrator);

        $this->actingAs($unverifiedSuper)->get('/admin')->assertStatus(403);
    }

    public function test_health_check_endpoint_is_operational_and_safe(): void
    {
        $response = $this->get('/up');
        $response->assertStatus(200);
        $response->assertSee('Application up');
        $response->assertDontSee('company_training');
        $response->assertDontSee('Stack trace');
    }

    private function createSyntheticCertificate(): Certificate
    {
        $category = TrainingCategory::factory()->create();
        $venue = Venue::factory()->create();
        $training = Training::factory()->for($category, 'category')->create([
            'title' => 'Occupational Safety Testing',
            'signatory_name' => 'Mohd Hizal',
            'signatory_title' => 'Managing Director',
        ]);
        $session = TrainingSession::factory()->for($training)->for($venue, 'venue')->create([
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'registration_deadline' => now()->subDays(3),
        ]);
        $user = User::factory()->create();
        $participant = Participant::create([
            'user_id' => $user->id,
            'full_name' => 'Ahmad Danial bin Razak',
            'email' => 'danial_p8_'.bin2hex(random_bytes(4)).'@example.test',
            'phone' => '012-3456789',
            'id_number' => '950101-14-5555',
        ]);
        $registration = Registration::create([
            'reference' => 'REG-P8-'.strtoupper(bin2hex(random_bytes(4))),
            'user_id' => $user->id,
            'training_session_id' => $session->id,
            'sponsorship' => 'self',
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 1,
            'total_cents' => 10000,
            'currency' => 'MYR',
            'terms_version' => '1.0',
            'terms_accepted_at' => now(),
            'submitted_at' => now(),
        ]);
        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 10000,
        ]);

        return Certificate::create([
            'registration_participant_id' => $regPart->id,
            'training_session_id' => $session->id,
            'training_id' => $training->id,
            'participant_id' => $participant->id,
            'approved_by' => $user->id,
            'number' => 'CERT-2026-TEST-'.strtoupper(bin2hex(random_bytes(3))),
            'verification_token' => 'VT-P8-'.strtoupper(bin2hex(random_bytes(10))),
            'file_path' => 'certificates/test.pdf',
            'status' => CertificateStatus::Valid,
            'issued_at' => now(),
            'snapshot' => [
                'participant_name' => $participant->full_name,
                'participant_id_number' => $participant->id_number,
                'training_title' => $training->title,
                'session_dates' => '27 Oct 2026 - 28 Oct 2026',
                'venue_name' => $venue->name,
                'signatory_name' => $training->signatory_name,
                'signatory_title' => $training->signatory_title,
            ],
        ]);
    }

    public function test_certificate_pdf_is_stored_in_private_storage(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $cert = $this->createSyntheticCertificate();

        $path = CertificatePdfService::generateAndSave($cert);
        $this->assertNotEmpty($path);

        // Verify stored on private 'local' disk, NOT on 'public' disk
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertTrue(Storage::disk('local')->exists("certificates/{$cert->number}.pdf"));
        $this->assertFalse(Storage::disk('public')->exists("certificates/{$cert->number}.pdf"));
    }

    public function test_personal_data_masking_adheres_to_pdpa_principles(): void
    {
        $participant = new Participant([
            'full_name' => 'Ahmad Daniel bin Razak',
            'email' => 'ahmad@example.test',
            'id_number' => '900101-14-5678',
        ]);

        $maskedId = $participant->maskedIdNumber();
        $this->assertSame('**********-5678', $maskedId);
        $this->assertStringNotContainsString('900101', $maskedId);

        $maskedName = CertificateVerificationController::maskFullName('Ahmad Daniel bin Razak');
        $this->assertSame('A**** D***** b** R****', $maskedName);
    }

    public function test_mailables_render_safely_with_html_escaping(): void
    {
        $maliciousInput = '<script>alert("xss")</script>';

        $payment = Payment::factory()->create();
        $mail1 = new PaymentReceivedMail($payment, $maliciousInput);
        $html1 = $mail1->render();
        $this->assertStringNotContainsString($maliciousInput, $html1);
        $this->assertStringContainsString('MIROS Training Portal', $html1);

        $mail2 = new PaymentFailedMail($payment, $maliciousInput);
        $html2 = $mail2->render();
        $this->assertStringNotContainsString($maliciousInput, $html2);

        $cert = $this->createSyntheticCertificate();
        $mail3 = new CertificateIssuedMail($cert, $maliciousInput);
        $html3 = $mail3->render();
        $this->assertStringNotContainsString($maliciousInput, $html3);

        $mail4 = new CertificateRevokedMail($cert, $maliciousInput);
        $html4 = $mail4->render();
        $this->assertStringNotContainsString($maliciousInput, $html4);
    }

    public function test_scheduled_tasks_are_properly_registered(): void
    {
        /** @var Schedule $schedule */
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $commands = $events->map(function ($event) {
            return $event->command;
        })->filter()->values();

        $this->assertTrue($commands->contains(fn ($c) => str_contains($c, 'media:cleanup')));
        $this->assertTrue($commands->contains(fn ($c) => str_contains($c, 'reservations:expire')));
        $this->assertTrue($commands->contains(fn ($c) => str_contains($c, 'notifications:retry')));
        $this->assertTrue($commands->contains(fn ($c) => str_contains($c, 'payments:reconcile')));
    }
}
