<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\StaffRole;
use App\Models\AttendanceRecord;
use App\Models\Participant;
use App\Models\Registration;
use App\Models\RegistrationParticipant;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\CertificateEligibilityService;
use App\Services\RegistrationAccessService;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceAndCheckinTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DevelopmentSeeder::class);
    }

    public function test_retired_attendance_routes_do_not_exist_and_return_not_found_for_all_roles(): void
    {
        $session = TrainingSession::first() ?? TrainingSession::factory()->create();

        $this->assertFalse(Route::has('filament.admin.pages.attendance'));
        $this->assertFalse(Route::has('admin.attendance.print'));

        // Guest
        $this->get('/admin/attendance')->assertNotFound();
        $this->get('/admin/attendance/print/'.$session->id)->assertNotFound();

        // Every staff and participant role
        foreach (StaffRole::cases() as $role) {
            $user = $this->staff($role);
            $this->actingAs($user)->get('/admin/attendance')->assertNotFound();
            $this->actingAs($user)->get('/admin/attendance?session='.$session->id)->assertNotFound();
            $this->actingAs($user)->get('/admin/attendance/print/'.$session->id)->assertNotFound();
        }
    }

    public function test_retired_attendance_navigation_and_reporting_stay_unavailable(): void
    {
        $staff = $this->staff();
        $participant = Participant::factory()->create();
        $session = TrainingSession::first() ?? TrainingSession::factory()->create();

        $this->actingAs($staff);

        $this->get('/admin')
            ->assertOk()
            ->assertDontSee('Attendance &amp; check-in', false)
            ->assertDontSee('Attendance & check-in')
            ->assertDontSee('Manage attendance')
            ->assertDontSee('Attendance to record')
            ->assertDontSee('Attendance statistics');

        $this->get('/admin/reports')
            ->assertOk()
            ->assertDontSee('Participant attendance')
            ->assertDontSee('Attendance rate');

        $this->get('/admin/completions?session='.$session->id)
            ->assertOk()
            ->assertDontSee('Minimum attendance');

        $this->get('/admin/participants/'.$participant->id)
            ->assertOk()
            ->assertDontSee('Session attendance records');
    }

    public function test_attendance_record_policy_allows_only_training_and_super_administrators(): void
    {
        $session = TrainingSession::first() ?? TrainingSession::factory()->create();
        $registration = Registration::factory()->for($session, 'session')->create(['status' => RegistrationStatus::Confirmed]);
        $participant = Participant::factory()->create();
        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 10000,
        ]);
        $record = AttendanceRecord::create([
            'training_session_id' => $session->id,
            'registration_participant_id' => $regPart->id,
            'recorded_by' => $registration->user_id,
            'status' => AttendanceStatus::Present,
            'check_in_method' => 'manual',
            'recorded_at' => now(),
        ]);

        foreach (StaffRole::cases() as $role) {
            $user = $this->staff($role);
            $canManageAttendance = in_array($role, [StaffRole::SuperAdministrator, StaffRole::TrainingAdministrator], true);
            $this->assertSame($canManageAttendance, $user->can('viewAny', AttendanceRecord::class));
            $this->assertSame($canManageAttendance, $user->can('view', $record));
            $this->assertSame($canManageAttendance, $user->can('create', AttendanceRecord::class));
            $this->assertSame($canManageAttendance, $user->can('update', $record));
            $this->assertFalse($user->can('delete', $record));
            $this->assertFalse($user->can('attendance.view'));
            $this->assertFalse($user->can('attendance.manage'));
        }

        $inactiveStaff = $this->staff(StaffRole::TrainingAdministrator);
        $inactiveStaff->forceFill(['is_active' => false])->save();
        $this->assertFalse($inactiveStaff->can('create', AttendanceRecord::class));
    }

    public function test_security_headers_disallow_camera_access_after_attendance_qr_retirement(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $this->actingAs($this->staff())
            ->get('/admin')
            ->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    public function test_historical_attendance_schema_is_preserved_without_exposing_attendance_to_participants(): void
    {
        foreach (['attendance_records', 'attendance_histories', 'participant_checkin_tokens'] as $table) {
            $this->assertTrue(Schema::hasTable($table), "Historical table {$table} must remain preserved.");
        }

        $session = TrainingSession::first() ?? TrainingSession::factory()->create();
        $user = User::factory()->create(['email' => 'historical-check@example.test']);
        $registration = Registration::factory()->for($session, 'session')->for($user, 'user')->create([
            'status' => RegistrationStatus::Confirmed,
        ]);
        $participant = Participant::create([
            'user_id' => $user->id,
            'full_name' => 'Historical Record Participant',
            'email' => 'historical-check@example.test',
            'phone' => '012-3456789',
        ]);
        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 10000,
        ]);

        AttendanceRecord::create([
            'training_session_id' => $session->id,
            'registration_participant_id' => $regPart->id,
            'recorded_by' => $user->id,
            'status' => AttendanceStatus::Present,
            'check_in_method' => 'manual',
            'recorded_at' => now(),
        ]);

        $this->assertDatabaseCount('attendance_records', 1);

        $code = RegistrationAccessService::issueForNewBooking($registration);
        $this->post(route('registration.status.access'), ['reference' => $registration->reference, 'access_code' => $code])
            ->assertRedirect(route('registration.status.result'));
        $this->get(route('registration.status.result'))
            ->assertOk()
            ->assertSee('Confirmed')
            ->assertDontSee('Historical Record Participant')
            ->assertDontSee('Certificate availability')
            ->assertDontSee('>Attendance<', false)
            ->assertDontSee('Not recorded yet');
    }

    public function test_certificate_verification_qr_workflow_remains_operational_without_attendance(): void
    {
        Storage::fake('local');

        $staff = $this->staff();
        $training = Training::factory()->create(['has_assessment' => false]);
        $session = TrainingSession::factory()->for($training)->create([
            'status' => SessionStatus::Completed,
            'starts_at' => now()->subDays(2),
            'ends_at' => now()->subDay(),
            'registration_deadline' => now()->subDays(3),
            'evaluation_required' => false,
        ]);
        $registration = Registration::factory()->for($session, 'session')->create(['status' => RegistrationStatus::Confirmed]);
        $participant = Participant::factory()->create(['full_name' => 'Nurul Iman binti Aziz']);
        $regPart = RegistrationParticipant::create([
            'registration_id' => $registration->id,
            'participant_id' => $participant->id,
            'fee_cents' => 10000,
        ]);

        CertificateEligibilityService::approveCompletion($regPart, $staff);
        $certificate = CertificateEligibilityService::issueCertificate($regPart->fresh(), $staff);

        $this->get(route('certificates.verify', ['verificationToken' => $certificate->verification_token]))
            ->assertOk()
            ->assertSee('Valid certificate')
            ->assertSee($certificate->number);
    }
}
