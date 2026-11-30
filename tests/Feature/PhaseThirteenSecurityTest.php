<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Filament\Pages\ManageTrainingCompletions;
use App\Livewire\PublicTrainingRegistration;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Training;
use App\Models\TrainingSession;
use App\Services\ReportService;
use App\Support\SafeCsv;
use Database\Seeders\PhaseThirteenDemoSeeder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PhaseThirteenSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    public function test_admin_favicon_uses_the_verified_proxy_scheme(): void
    {
        config(['security.trusted_proxies' => ['10.20.0.15']]);
        $this->withServerVariables(['REMOTE_ADDR' => '10.20.0.15'])
            ->withHeader('X-Forwarded-Proto', 'https')->get('http://localhost:8443/admin/login')
            ->assertOk()->assertSee('https://localhost:8443/images/favicon.svg', false)
            ->assertDontSee('http://localhost:8443/images/favicon.svg', false);
    }

    public function test_billplz_pending_return_requires_verified_access_without_changing_payment(): void
    {
        config(['payment.default' => 'billplz']);
        $registration = Registration::factory()->create(['status' => 'awaiting_payment']);
        $payment = Payment::factory()->for($registration)->create(['provider' => 'billplz', 'status' => 'pending']);
        $before = $payment->fresh()->getRawOriginal();
        $this->get(route('payments.return', $registration->reference))->assertRedirect(route('registration.status'));
        $this->actingAs($this->staff(StaffRole::Participant))->get(route('payments.return', $registration->reference))
            ->assertRedirect(route('registration.status'));
        $this->actingAs($registration->user)->get(route('payments.return', $registration->reference))->assertOk();
        $this->assertSame($before, $payment->fresh()->getRawOriginal());
    }

    #[TestWith(['syncSession', []])]
    #[TestWith(['approveCompletionAction', [1]])]
    #[TestWith(['markNotCompletedAction', [1]])]
    #[TestWith(['lockCompletions', []])]
    #[TestWith(['reopenCompletions', ['Synthetic authorized correction']])]
    #[TestWith(['sendFeedbackInvites', []])]
    public function test_read_only_completion_viewer_cannot_invoke_certificate_mutations(string $action, array $arguments): void
    {
        Mail::fake();
        $session = TrainingSession::factory()->create();
        $before = $session->fresh()->getRawOriginal();

        $registrationStaff = $this->staff(StaffRole::RegistrationStaff);
        $this->actingAs($registrationStaff)->get('/admin/completions')->assertForbidden();

        $registrationStaff->givePermissionTo('certificates.view');
        $this->actingAs($registrationStaff);
        Livewire::test(ManageTrainingCompletions::class)->set('sessionId', $session->id)
            ->call($action, ...$arguments)->assertForbidden();
        $this->assertSame($before, $session->fresh()->getRawOriginal());
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    public function test_certificate_manager_cannot_finalize_a_future_session(): void
    {
        $session = TrainingSession::factory()->create(['starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(3), 'registration_deadline' => now()->addDay()]);
        $this->actingAs($this->staff());
        Livewire::test(ManageTrainingCompletions::class)->set('sessionId', $session->id)
            ->call('lockCompletions')->assertStatus(422);
        $this->assertNull($session->fresh()->completion_finalized_at);
    }

    public function test_forged_final_step_cannot_skip_participant_validation(): void
    {
        $session = $this->bookableSession();
        $count = Registration::count();
        Livewire::test(PublicTrainingRegistration::class, ['training' => $session->training, 'session' => $session])
            ->set('currentStep', 4)->set('termsAccepted', true)->set('privacyAccepted', true)
            ->call('submit')->assertHasErrors(['participants.0.full_name', 'participants.0.email', 'participants.0.phone']);
        $this->assertSame($count, Registration::count());
    }

    public function test_forged_first_step_cannot_skip_privacy_acknowledgement(): void
    {
        $session = $this->bookableSession();
        $count = Registration::count();
        Livewire::test(PublicTrainingRegistration::class, ['training' => $session->training, 'session' => $session])
            ->set('participants', [['full_name' => 'Synthetic Learner', 'email' => 'phase13@example.test', 'phone' => '+60123456789']])
            ->set('termsAccepted', true)->set('currentStep', 1)
            ->call('submit')->assertHasErrors(['privacyAccepted']);
        $this->assertSame($count, Registration::count());
    }

    public function test_csv_exports_neutralize_formulas_and_keep_ordinary_values(): void
    {
        $stream = fopen('php://temp', 'w+');
        SafeCsv::writeRow($stream, ['=1+1', '+60123456789', '-1+1', '@SUM(A1)', "\t=1", '  =1', 'Ordinary name', 12]);
        rewind($stream);
        $this->assertSame(["'=1+1", "'+60123456789", "'-1+1", "'@SUM(A1)", "'\t=1", "'  =1", 'Ordinary name', '12'], fgetcsv($stream, escape: ''));
        fclose($stream);
        $registration = Registration::factory()->create();
        $registration->user->update(['name' => '=1+1']);
        $response = ReportService::exportReportCsv('registrations', $this->staff());
        ob_start();
        $response->sendContent();
        $csv = ob_get_clean();
        $this->assertStringContainsString("'=1+1", $csv);
    }

    private function bookableSession(): TrainingSession
    {
        $training = Training::factory()->published()->create();

        return TrainingSession::factory()->for($training)->create(['status' => 'scheduled', 'capacity' => 10,
            'starts_at' => now()->addDays(10), 'ends_at' => now()->addDays(11), 'registration_deadline' => now()->addDays(5)]);
    }

    public function test_demo_seeder_refuses_non_staging_environments(): void
    {
        $count = Training::count();
        try {
            $this->seed(PhaseThirteenDemoSeeder::class);
            $this->fail('Demo fixtures must never target development or test databases.');
        } catch (\LogicException $exception) {
            $this->assertStringContainsString('isolated staging database', $exception->getMessage());
        }
        $this->assertSame($count, Training::count());
    }

    public function test_staging_storage_namespace_prevents_same_filename_overwrites(): void
    {
        $originalStorage = $this->app->storagePath();
        $originalEnv = $_ENV['STORAGE_NAMESPACE'] ?? null;
        $originalServer = $_SERVER['STORAGE_NAMESPACE'] ?? null;
        $originalProcess = getenv('STORAGE_NAMESPACE');
        $temporary = sys_get_temp_dir().'/phase13-storage-'.bin2hex(random_bytes(8));
        $this->app->useStoragePath($temporary);
        try {
            $_ENV['STORAGE_NAMESPACE'] = $_SERVER['STORAGE_NAMESPACE'] = '';
            putenv('STORAGE_NAMESPACE=');
            $development = require base_path('config/filesystems.php');
            $_ENV['STORAGE_NAMESPACE'] = $_SERVER['STORAGE_NAMESPACE'] = 'staging';
            putenv('STORAGE_NAMESPACE=staging');
            $staging = require base_path('config/filesystems.php');
            $developmentDisk = Storage::build($development['disks']['local']);
            $stagingDisk = Storage::build($staging['disks']['local']);
            $developmentDisk->put('certificates/SAME.pdf', 'original development PDF');
            $stagingDisk->put('certificates/SAME.pdf', 'fictional staging PDF');
            $this->assertSame('original development PDF', $developmentDisk->get('certificates/SAME.pdf'));
            $this->assertSame('fictional staging PDF', $stagingDisk->get('certificates/SAME.pdf'));
            $this->assertNotSame($development['disks']['public']['root'], $staging['disks']['public']['root']);
            $this->assertSame('/storage-staging', $staging['disks']['public']['url']);
        } finally {
            if ($originalEnv === null) {
                unset($_ENV['STORAGE_NAMESPACE']);
            } else {
                $_ENV['STORAGE_NAMESPACE'] = $originalEnv;
            }
            if ($originalServer === null) {
                unset($_SERVER['STORAGE_NAMESPACE']);
            } else {
                $_SERVER['STORAGE_NAMESPACE'] = $originalServer;
            }
            putenv($originalProcess === false ? 'STORAGE_NAMESPACE' : 'STORAGE_NAMESPACE='.$originalProcess);
            $this->app->useStoragePath($originalStorage);
            (new Filesystem)->deleteDirectory($temporary);
        }
    }

    public function test_browser_cannot_replace_the_server_generated_registration_retry_key(): void
    {
        $session = $this->bookableSession();
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(PublicTrainingRegistration::class, ['training' => $session->training, 'session' => $session])
            ->set('idempotencyKey', 'unrelated-registration-retry-key');
    }
}
