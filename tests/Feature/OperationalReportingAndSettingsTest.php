<?php

namespace Tests\Feature;

use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Filament\Pages\ManageSettings;
use App\Filament\Pages\ReportsPage;
use App\Filament\Widgets\RegistrationActivity;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\NotificationOutbox;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\SiteSetting;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Models\User;
use App\Services\ReportService;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\TestCase;

class OperationalReportingAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DevelopmentSeeder::class);
    }

    public function test_pending_payment_report_and_export_distinguish_test_and_business_amounts(): void
    {
        $before = ReportService::getPendingPaymentSummary();
        $business = Payment::factory()->create(['status' => 'pending', 'environment' => 'production', 'provider' => 'billplz', 'amount_cents' => 15000, 'currency' => 'MYR']);
        $sandbox = Payment::factory()->create(['status' => 'pending', 'environment' => 'test', 'provider' => 'stripe', 'amount_cents' => 32000, 'currency' => 'MYR']);
        $foreign = Payment::factory()->create(['status' => 'pending', 'amount_cents' => 123000, 'currency' => 'USD']);
        $settled = Payment::factory()->create(['status' => 'succeeded', 'amount_cents' => 456000, 'currency' => 'MYR']);

        $summary = ReportService::getPendingPaymentSummary();
        $this->assertSame($before['business_pending_cents'] + 15000, $summary['business_pending_cents']);
        $this->assertSame($before['test_pending_cents'] + 32000, $summary['test_pending_cents']);
        $newRecords = $summary['records']->modelKeys();
        $this->assertEqualsCanonicalizing([$business->id, $sandbox->id], array_values(array_diff($newRecords, $before['records']->modelKeys())));

        $csv = ReportService::exportReportCsv('pending_payments', $this->staff());
        ob_start();
        $csv->sendContent();
        $content = ob_get_clean();
        $this->assertStringContainsString('Payment mode', $content);
        $this->assertStringContainsString(',Business', $content);
        $this->assertStringContainsString(',TEST', $content);
        $this->assertStringNotContainsString($foreign->reference, $content);
        $this->assertStringNotContainsString($settled->reference, $content);
    }

    public function test_registration_summary_report_with_date_filters(): void
    {
        $session = TrainingSession::first() ?? TrainingSession::factory()->create();
        $user = User::factory()->create();

        Registration::create([
            'reference' => 'REG-REP-001',
            'user_id' => $user->id,
            'training_session_id' => $session->id,
            'sponsorship' => 'self',
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 2,
            'total_cents' => 25000,
            'currency' => 'MYR',
            'terms_version' => '1.0',
            'terms_accepted_at' => now(),
            'submitted_at' => now(),
            'created_at' => now(),
        ]);

        $summary = ReportService::getRegistrationSummary(now()->subDay()->toDateString(), now()->addDay()->toDateString());

        $this->assertGreaterThanOrEqual(1, $summary['total_registrations']);
        $this->assertGreaterThanOrEqual(2, $summary['total_seats']);
        $this->assertGreaterThanOrEqual(25000, $summary['total_cents']);
    }

    public function test_programme_popularity_report_calculates_confirmed_seats_and_revenue(): void
    {
        $training = Training::first();
        $session = TrainingSession::where('training_id', $training->id)->first();
        $user = User::factory()->create();

        Registration::create([
            'reference' => 'REG-POP-001',
            'user_id' => $user->id,
            'training_session_id' => $session->id,
            'sponsorship' => 'self',
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 3,
            'total_cents' => 30000,
            'currency' => 'MYR',
            'terms_version' => '1.0',
            'terms_accepted_at' => now(),
            'submitted_at' => now(),
        ]);

        $popularity = ReportService::getProgrammePopularity();
        $item = $popularity->firstWhere('id', $training->id);

        $this->assertNotNull($item);
        $this->assertGreaterThanOrEqual(3, $item->confirmed_seats);
        $this->assertGreaterThanOrEqual(30000, $item->total_revenue_cents);
    }

    public function test_capacity_utilization_report_accuracy(): void
    {
        $session = TrainingSession::factory()->create([
            'capacity' => 20,
            'status' => SessionStatus::Open,
            'starts_at' => now()->addDays(5),
            'ends_at' => now()->addDays(5)->addHours(8),
            'registration_deadline' => now()->addDays(3),
        ]);

        $user = User::factory()->create();

        Registration::create([
            'reference' => 'REG-CAP-001',
            'user_id' => $user->id,
            'training_session_id' => $session->id,
            'sponsorship' => 'self',
            'status' => RegistrationStatus::Confirmed,
            'seat_count' => 5,
            'total_cents' => 50000,
            'currency' => 'MYR',
            'terms_version' => '1.0',
            'terms_accepted_at' => now(),
            'submitted_at' => now(),
        ]);

        $report = ReportService::getCapacityUtilizationReport();
        $row = $report->firstWhere('session_id', $session->id);

        $this->assertNotNull($row);
        $this->assertEquals(20, $row->capacity);
        $this->assertEquals(5, $row->reserved_seats);
        $this->assertEquals(15, $row->available_seats);
        $this->assertEquals(25.0, $row->utilization_rate);
    }

    public function test_report_csv_export_streams_and_logs_audit_trail(): void
    {
        $staff = $this->staff();

        $response = ReportService::exportReportCsv('registrations', $staff);

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('text/csv', $response->headers->get('Content-Type'));

        $audit = AuditLog::where('event', 'report.exported_csv')
            ->where('user_id', $staff->id)
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals('registrations', $audit->metadata['report']);
    }

    public function test_company_management_shows_pending_approvals_and_participants(): void
    {
        $company = Company::create([
            'name' => 'Petronas Dagangan Bhd',
            'registration_number' => '198201001234',
            'contact_person' => 'Razak bin Ahmad',
            'phone' => '03-20515000',
            'billing_email' => 'finance@petronas.test',
        ]);

        $session = TrainingSession::first();
        $user = User::factory()->create();

        // 1 pending registration
        Registration::create([
            'reference' => 'REG-CORP-001',
            'user_id' => $user->id,
            'company_id' => $company->id,
            'training_session_id' => $session->id,
            'sponsorship' => 'company',
            'status' => RegistrationStatus::AwaitingApproval,
            'seat_count' => 2,
            'total_cents' => 20000,
            'currency' => 'MYR',
            'terms_version' => '1.0',
            'terms_accepted_at' => now(),
            'submitted_at' => now(),
        ]);

        $this->assertEquals(1, $company->pendingRegistrations()->count());
    }

    public function test_website_settings_can_be_updated_and_persisted(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff);

        Livewire::test(ManageSettings::class)
            ->fillForm([
                'company_name' => 'Apex Safety & Training Solutions Sdn Bhd',
                'company_email' => 'contact@apexsafety.test',
                'company_phone' => '+60 3-8888 7777',
                'company_location' => 'Level 8, Menara Apex, Cyberjaya, Selangor',
                'company_footer' => 'Excellence in occupational safety and technical workplace skills.',
                'company_logo' => '/images/apex-logo.svg',
                'social_linkedin' => 'https://linkedin.com/company/apex-safety',
                'social_facebook' => 'https://facebook.com/apexsafety',
                'social_twitter' => 'https://x.com/apexsafety',
                'registration_instructions' => 'Register up to 10 participants. Corporate verification within 48 hours.',
                'contact_info' => 'Enquiries: contact@apexsafety.test',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertEquals('Apex Safety & Training Solutions Sdn Bhd', SiteSetting::get('company.name'));
        $this->assertEquals('contact@apexsafety.test', SiteSetting::get('company.email'));
        $this->assertEquals('+60 3-8888 7777', SiteSetting::get('company.phone'));

        // Verify audit log
        $audit = AuditLog::where('event', 'settings.updated')->latest()->first();
        $this->assertNotNull($audit);
        $this->assertEquals($staff->id, $audit->user_id);
    }

    public function test_public_layout_composer_reflects_updated_website_settings(): void
    {
        SiteSetting::set('company.name', 'Updated Brand Name');
        SiteSetting::set('company.email', 'brand@example.test');

        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('Updated Brand Name');
        $response->assertSee('brand@example.test');
    }

    public function test_notification_retry_command_processes_failed_outbox_entries(): void
    {
        Mail::fake();

        $session = TrainingSession::first();
        $user = User::factory()->create();

        $reg = Registration::create([
            'reference' => 'REG-OUTBOX-001',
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

        $failedOutbox = NotificationOutbox::create([
            'recipient_email' => 'retry.recipient@example.test',
            'notification_type' => 'registration_received',
            'subject' => 'Registration Received — REG-OUTBOX-001',
            'payload' => ['registration_id' => $reg->id, 'reference' => $reg->reference],
            'status' => 'failed',
            'attempts' => 1,
            'error_message' => 'Connection timeout to SMTP host',
        ]);

        $this->artisan('notifications:retry')
            ->expectsOutputToContain('Successfully redelivered 1 notification(s)')
            ->assertExitCode(0);

        $failedOutbox->refresh();
        $this->assertEquals('sent', $failedOutbox->status);
        $this->assertEquals(2, $failedOutbox->attempts);
        $this->assertNotNull($failedOutbox->sent_at);
        $this->assertNull($failedOutbox->error_message);
    }

    public function test_notification_retry_is_scheduled(): void
    {
        $schedule = app(Schedule::class);
        $events = collect($schedule->events());

        $hasRetryCommand = $events->contains(function ($event) {
            return str_contains($event->command, 'notifications:retry');
        });

        $this->assertTrue($hasRetryCommand, 'notifications:retry should be registered in the console scheduler.');
    }

    public function test_registration_activity_chart_keeps_all_status_labels_and_empty_reports_show_guidance(): void
    {
        $widget = new class extends RegistrationActivity
        {
            public function exposedOptions(): string
            {
                return $this->getOptions()->toHtml();
            }
        };
        $this->assertStringContainsString('autoSkip: false', $widget->exposedOptions());

        TrainingSession::query()->update([
            'status' => SessionStatus::Open,
            'completion_finalized_at' => null,
            'registration_deadline' => now()->addDays(2),
            'starts_at' => now()->addDays(3),
            'ends_at' => now()->addDays(4),
        ]);
        $this->actingAs($this->staff());
        Livewire::withQueryParams(['report' => 'completions'])
            ->test(ReportsPage::class)
            ->assertSee('No completed sessions recorded yet.');
    }
}
