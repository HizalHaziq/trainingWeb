<?php

namespace Tests\Feature;

use App\Enums\CertificateStatus;
use App\Enums\StaffRole;
use App\Filament\Pages\ManageSettings;
use App\Filament\Pages\ManageTrainingCompletions;
use App\Filament\Pages\ReportsPage;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Filament\Resources\Participants\Pages\ListParticipants;
use App\Filament\Resources\Registrations\Pages\ViewRegistration;
use App\Mail\RegistrationReceivedMail;
use App\Models\Banner;
use App\Models\Certificate;
use App\Models\Company;
use App\Models\Instructor;
use App\Models\Participant;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\SiteSetting;
use App\Models\TrainingCompletionRecord;
use App\Models\TrainingEvaluation;
use App\Models\TrainingSession;
use App\Services\ReportService;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification as UiNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminStabilityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_registered_admin_pages_render_with_related_records(): void
    {
        $this->actingAs($this->staff());
        $session = TrainingSession::factory()->create();
        $company = Company::factory()->create();
        $person = Participant::factory()->create();
        $registration = Registration::factory()->for($session, 'session')->create();
        $regPart = $registration->registrationParticipants()->create(['participant_id' => $person->id, 'fee_cents' => 45000]);
        $payment = Payment::factory()->for($registration)->create();
        $banner = Banner::factory()->create();
        $cert = Certificate::create([
            'registration_participant_id' => $regPart->id,
            'approved_by' => $this->staff()->id,
            'number' => 'CERT-2026-000099',
            'status' => CertificateStatus::Valid,
            'issued_at' => now(),
            'snapshot' => ['participant_name' => 'Test User', 'training_title' => 'Test Course'],
        ]);
        $evaluation = TrainingEvaluation::create([
            'training_session_id' => $session->id,
            'registration_participant_id' => $regPart->id,
            'overall_rating' => 5,
            'trainer_rating' => 5,
            'content_rating' => 5,
            'materials_rating' => 5,
            'facilities_rating' => 5,
            'organization_rating' => 5,
            'usefulness_rating' => 5,
            'submitted_at' => now(),
        ]);
        foreach (app('router')->getRoutes() as $route) {
            $name = $route->getName();
            if (! str_starts_with((string) $name, 'filament.admin.') || ! in_array('GET', $route->methods()) || str_contains($name, '.auth.')) {
                continue;
            }
            $record = match (explode('/', $route->uri())[1] ?? '') {
                'trainings' => $session->training_id,
                'training-sessions' => $session->id,
                'venues' => $session->venue_id,
                'instructors' => Instructor::factory()->create()->id,
                'companies' => $company->id,
                'participants' => $person->id,
                'registrations' => $registration->id,
                'banners' => $banner->id,
                'payments' => $payment->id,
                'certificates' => $cert->id,
                'training-evaluations' => $evaluation->id,
                default => null,
            };
            $this->get(route($name, $route->parameterNames() ? ['record' => $record] : []))->assertOk();
        }
    }

    public static function rosterRoles(): array
    {
        return [
            'participant' => [StaffRole::Participant],
            'finance' => [StaffRole::FinanceStaff],
            'training administrator' => [StaffRole::TrainingAdministrator],
            'registration staff' => [StaffRole::RegistrationStaff],
            'super administrator' => [StaffRole::SuperAdministrator],
        ];
    }

    #[DataProvider('rosterRoles')]
    public function test_retired_attendance_pages_and_printed_rosters_return_not_found(StaffRole $role): void
    {
        $session = TrainingSession::factory()->create();
        $this->actingAs($this->staff($role));
        $this->get('/admin/attendance')->assertNotFound();
        $this->get('/admin/attendance/print/'.$session->id)->assertNotFound();
    }

    public function test_unprivileged_users_cannot_export_reports_directly(): void
    {
        $user = $this->staff(StaffRole::Participant);
        $this->expectException(AuthorizationException::class);
        ReportService::exportReportCsv('pending_payments', $user);
    }

    public function test_training_administrator_cannot_select_or_forge_financial_report_state(): void
    {
        $this->actingAs($this->staff(StaffRole::TrainingAdministrator));
        Livewire::test(ReportsPage::class)->assertDontSee('Pending payments')->call('setReport', 'pending_payments')->assertForbidden();
    }

    public function test_finance_can_view_payment_report_but_cannot_forge_registration_approval(): void
    {
        $registration = Registration::factory()->create(['status' => 'awaiting_approval']);
        $this->actingAs($this->staff(StaffRole::FinanceStaff));
        $this->get('/admin/reports?report=pending_payments')->assertOk();
        $this->get('/admin/registrations')->assertForbidden();
        $this->assertSame('awaiting_approval', $registration->fresh()->status->value);
    }

    public function test_registration_staff_cannot_forge_simulated_financial_confirmation(): void
    {
        $registration = Registration::factory()->create(['status' => 'awaiting_payment']);
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        Livewire::test(ViewRegistration::class, ['record' => $registration->getKey()])
            ->call('mountAction', 'simulate_payment')
            ->call('callMountedAction');
        $this->assertSame('awaiting_payment', $registration->fresh()->status->value);
    }

    public function test_completion_action_rejects_a_participant_from_another_session(): void
    {
        $registration = Registration::factory()->create(['status' => 'confirmed']);
        $person = Participant::factory()->create();
        $pivot = $registration->registrationParticipants()->create(['participant_id' => $person->id, 'fee_cents' => 45000]);
        $otherSession = TrainingSession::factory()->create();
        $this->actingAs($this->staff());
        Livewire::test(ManageTrainingCompletions::class)->set('sessionId', $otherSession->id)->call('approveCompletionAction', $pivot->id);
        $this->assertSame(0, TrainingCompletionRecord::count());
    }

    public function test_invalid_report_dates_show_validation_without_a_server_error(): void
    {
        $this->actingAs($this->staff());
        Livewire::test(ReportsPage::class)->set('startDate', 'not-a-date')->call('exportCsv')->assertHasErrors(['startDate']);
    }

    public static function reportTypes(): array
    {
        return array_map(fn (string $type): array => [$type], ['registrations', 'popularity', 'session_counts', 'company_sponsorship', 'cancellations_rejections', 'capacity', 'pending_payments', 'completions']);
    }

    #[DataProvider('reportTypes')]
    public function test_all_report_views_render_when_company_registrations_exist(string $report): void
    {
        $this->actingAs($this->staff());
        $company = Company::factory()->create();
        Registration::factory()->for($company)->create();
        $this->get('/admin/reports?report='.$report)->assertOk()->assertDontSee('Internal Server Error');
    }

    #[DataProvider('reportTypes')]
    public function test_every_available_report_exports_real_csv_columns(string $report): void
    {
        $user = $this->staff();
        $this->actingAs($user);
        $csv = TestResponse::fromBaseResponse(ReportService::exportReportCsv($report, $user))->streamedContent();
        $header = str_getcsv(strtok($csv, "\n"), escape: '');

        $this->assertGreaterThanOrEqual(3, count($header));
        $this->assertStringNotContainsString('Report not found', $csv);
    }

    public function test_session_registration_csv_contains_schedule_and_seat_counts_in_malaysia_time(): void
    {
        $user = $this->staff();
        $session = TrainingSession::factory()->create(['starts_at' => '2026-11-16 01:00:00', 'ends_at' => '2026-11-16 09:00:00', 'registration_deadline' => '2026-11-15 01:00:00', 'capacity' => 20]);
        Registration::factory()->for($session, 'session')->create(['status' => 'confirmed', 'seat_count' => 3]);
        Registration::factory()->for($session, 'session')->create(['status' => 'awaiting_payment', 'seat_count' => 2]);
        $csv = TestResponse::fromBaseResponse(ReportService::exportReportCsv('session_counts', $user))->streamedContent();
        $row = str_getcsv(explode("\n", trim($csv))[1], escape: '');

        $this->assertSame((string) $session->id, $row[0]);
        $this->assertSame($session->training->title, $row[1]);
        $this->assertSame('2026-11-16 09:00', $row[2]);
        $this->assertSame('20', $row[4]);
        $this->assertSame('3', $row[6]);
        $this->assertSame('2', $row[7]);
    }

    public function test_company_report_hides_billing_email_from_staff_without_financial_permission(): void
    {
        $company = Company::factory()->create(['billing_email' => 'private-billing@example.test']);
        $user = $this->staff(StaffRole::RegistrationStaff);
        $this->actingAs($user);
        $this->get('/admin/reports?report=company_sponsorship')->assertOk()->assertDontSee($company->billing_email);
        $csv = TestResponse::fromBaseResponse(ReportService::exportReportCsv('company_sponsorship', $user))->streamedContent();
        $this->assertStringNotContainsString($company->billing_email, $csv);

        $user = $this->staff();
        $this->actingAs($user);
        $this->get('/admin/reports?report=company_sponsorship')->assertOk()->assertSee($company->name);
        $csv = TestResponse::fromBaseResponse(ReportService::exportReportCsv('company_sponsorship', $user))->streamedContent();
        $this->assertStringContainsString($company->billing_email, $csv);
    }

    public function test_permissions_policy_blocks_camera_across_admin_and_public_routes(): void
    {
        $this->actingAs($this->staff());
        $this->get('/admin')->assertOk()->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
        $this->get('/')->assertOk()->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    }

    #[TestWith(['array'])]
    #[TestWith(['log'])]
    public function test_local_notification_resend_discloses_no_inbox_delivery_and_preserves_its_audit(string $mailer): void
    {
        config(['mail.default' => $mailer]);
        Mail::fake();
        $registration = Registration::factory()->create();
        $status = $registration->status;
        $this->actingAs($this->staff());

        Livewire::test(ViewRegistration::class, ['record' => $registration->getKey()])
            ->callAction(TestAction::make('resend_email'))
            ->assertNotified(UiNotification::make()->success()
                ->title('Notification prepared locally')
                ->body('External email delivery is unavailable. No message was sent to the participant’s inbox.'));

        Mail::assertSent(RegistrationReceivedMail::class);
        $this->assertDatabaseHas('notification_outbox', ['notification_type' => 'registration_received', 'status' => 'sent']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'registration.email_resent', 'subject_id' => $registration->id]);
        $this->assertSame($status, $registration->fresh()->status);
    }

    public function test_failed_notification_resend_is_reported_as_failed_and_retained_for_retry(): void
    {
        $registration = Registration::factory()->create();
        $this->actingAs($this->staff());
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('Synthetic transport failure'));
        Livewire::test(ViewRegistration::class, ['record' => $registration->getKey()])
            ->callAction(TestAction::make('resend_email'))
            ->assertNotified('Notification delivery failed');
        $this->assertDatabaseHas('notification_outbox', ['notification_type' => 'registration_received', 'status' => 'failed']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'registration.email_resend_failed', 'subject_id' => $registration->id]);
    }

    public function test_settings_can_clear_optional_values_through_both_save_controls(): void
    {
        $this->actingAs($this->staff());
        foreach ([false, true] as $headerAction) {
            $component = Livewire::test(ManageSettings::class)->fillForm([
                'company_name' => 'Synthetic settings', 'company_email' => 'settings@example.test',
                'company_logo' => null, 'company_phone' => null, 'company_location' => null,
                'company_footer' => null, 'registration_instructions' => null, 'contact_info' => null,
            ]);
            if ($headerAction) {
                $component->callAction('save')->assertHasNoFormErrors();
            } else {
                $component->call('save')->assertHasNoFormErrors();
            }
            $this->assertSame('', SiteSetting::get('company.logo'));
            $this->assertSame('', SiteSetting::get('company.phone'));
        }
    }

    public function test_company_billing_is_excluded_from_unauthorized_form_state_and_forged_changes(): void
    {
        $company = Company::factory()->create(['billing_email' => 'private-billing@example.test', 'billing_address' => 'Private billing address']);
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        $component = Livewire::test(EditCompany::class, ['record' => $company->id]);
        $this->assertNull($component->get('data.billing_email'));
        $this->assertNull($component->get('data.billing_address'));
        $component->set('data.billing_email', 'forged@example.test')->fillForm(['name' => 'Updated contact name'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('private-billing@example.test', $company->fresh()->billing_email);
        $this->assertSame('Private billing address', $company->fresh()->billing_address);
    }

    public function test_company_export_omits_billing_contacts_without_financial_permission(): void
    {
        Company::factory()->create(['billing_email' => 'restricted@example.test']);
        $this->actingAs($this->staff(StaffRole::RegistrationStaff));
        $component = Livewire::test(ListCompanies::class)->callAction(TestAction::make('export_csv')->table());
        $this->assertArrayHasKey('download', $component->effects);
        $this->assertStringNotContainsString('restricted@example.test', base64_decode($component->effects['download']['content']));
    }

    public function test_retired_attendance_report_cannot_be_exported(): void
    {
        $this->expectException(AuthorizationException::class);
        ReportService::exportReportCsv('attendance', $this->staff());
    }

    public function test_duplicate_filter_includes_matching_identifiers_with_different_emails(): void
    {
        $this->actingAs($this->staff());
        $left = Participant::factory()->create(['email' => 'one@example.test', 'id_number' => 'SYNTHETIC1234']);
        $right = Participant::factory()->create(['email' => 'two@example.test', 'id_number' => 'SYNTHETIC1234']);
        $unique = Participant::factory()->create(['email' => 'unique@example.test', 'id_number' => 'SYNTHETIC5678']);
        Livewire::test(ListParticipants::class)->filterTable('potential_duplicates')
            ->assertCanSeeTableRecords([$left, $right])->assertCanNotSeeTableRecords([$unique]);
    }

    public function test_report_date_filters_use_malaysia_calendar_days(): void
    {
        $included = Registration::factory()->create(['created_at' => '2026-10-01 00:00:00', 'submitted_at' => '2026-10-31 16:15:00']);
        Registration::factory()->create(['submitted_at' => '2026-10-31 15:59:59']);
        Registration::factory()->create(['submitted_at' => '2026-11-01 16:00:00']);
        $summary = ReportService::getRegistrationSummary('2026-11-01', '2026-11-01');
        $this->assertSame([$included->id], $summary['records']->modelKeys());
        $this->assertSame(1, $summary['total_registrations']);
    }

    public function test_dashboard_table_pagination_landmarks_have_distinct_names(): void
    {
        $this->actingAs($this->staff());
        TrainingSession::factory()->create();
        Registration::factory()->create();

        $this->get('/admin')->assertOk()
            ->assertSee('Welcome to MIROS Training Portal')
            ->assertSee('What needs your attention today')
            ->assertSee('Upcoming sessions pagination')
            ->assertSee('Recent registrations pagination');
    }

    public function test_training_sessions_resource_enforces_role_permissions_and_renders_tabs(): void
    {
        $session = TrainingSession::factory()->create();

        $this->actingAs($this->staff(StaffRole::FinanceStaff))
            ->get('/admin/training-sessions')
            ->assertForbidden();

        $this->actingAs($this->staff(StaffRole::TrainingAdministrator))
            ->get('/admin/training-sessions')
            ->assertOk()
            ->assertSee('Training Sessions')
            ->assertSee('Create Training Session');

        $this->actingAs($this->staff(StaffRole::TrainingAdministrator))
            ->get('/admin/training-sessions/'.$session->id.'/edit')
            ->assertOk()
            ->assertSee('Training Programme')
            ->assertSee('Session Schedule')
            ->assertSee('Malaysia Time (MYT');
    }
}
